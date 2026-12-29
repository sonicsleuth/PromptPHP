<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * An abstraction for common CRUD statements in Google Cloud BigQuery - https://cloud.google.com/bigquery
 *
 * The methods have the same names and arguments as the base Model (/app/core/Model.php), which works with MySQL.
 *
 * AI GUIDANCE
 * - Create it with "new GCP_BigQuery()", or write a Model in /app/models/ with "class PageView extends GCP_BigQuery" and
 *   load that with $this->model('PageView').
 * - The settings come from environment variables, read in /app/config/gcp.php. Never write a key in a PHP file, and keep
 *   the service account key file in /.gcp/, which Git ignores. Never put it in /public/.
 * - Pass every value as a bound parameter. $table, $where, and $fields are placed in the SQL unchanged, so never take
 *   them from a request.
 * - Write a placeholder as :name, as in the base Model, or as @name, as in Google's documentation. For a list of values,
 *   bind an array: "id IN UNNEST(:ids)".
 * - A table name can be "table", which uses the dataset in GCP_BIGQUERY_DATASET, "dataset.table", or
 *   "`project.dataset.table`". The SQL is GoogleSQL, not MySQL.
 * - SQL and connection errors do not throw an exception. The method returns false, $this->error holds the message, and the
 *   message goes to the PHP error log, without the bound values. Compare the result with === false.
 * - "new GCP_BigQuery()" throws a DatabaseConnectionException if the settings are incomplete or the key file cannot be
 *   read. App.php then displays /app/views/errors/500.php. It does not contact Google, so a refused key shows up as false
 *   from the first query.
 *
 * DIFFERENCES FROM THE BASE MODEL
 * - insert() returns the number of rows added, not an ID, because BigQuery has no auto-increment columns. Create the ID
 *   first, for example with bin2hex(random_bytes(16)), and insert it with the other values.
 * - update() counts every row that matches $where, even when the new values equal the old ones.
 * - insert() and update() convert each value to the type of its column. In other statements, the type comes from the PHP
 *   value, so bind 5 and not "5" for an INT64 column. Text works for dates and times.
 * - In run() and selectExtended(), a null is bound as a STRING. For another type, write NULL in the SQL instead.
 * - Each statement is saved at once. For a transaction, send BEGIN TRANSACTION, the statements, and COMMIT TRANSACTION
 *   as one text to run().
 * - BigQuery is made for reports on large tables. Every statement takes about a second or more, and Google can charge for
 *   the data it reads. Name the columns you need in $fields, because LIMIT does not lower the cost. Do not use it for data
 *   that every page needs, or to save rows one by one on a busy page.
 * - INSERT, UPDATE, and DELETE need a Google Cloud project with billing turned on.
 *
 * RESULT TYPES
 * - INT64, FLOAT64, and BOOL become int, float, and bool. NUMERIC and BIGNUMERIC stay text, so that no digits are lost.
 * - DATETIME is text, such as "2026-01-31 14:30:00". TIMESTAMP is text in UTC, such as "2026-01-31 14:30:00+00:00".
 * - ARRAY and STRUCT become PHP arrays. JSON is text, so use json_decode(). BYTES is the original binary data.
 * - Text is returned exactly as it is stored. Escape it with htmlspecialchars() when you display it.
 * - All records are loaded into memory. Use LIMIT for a large result.
 *
 * HOW TO USE:
 * $bigQuery = new GCP_BigQuery();
 *
 * $bigQuery->insert('page_views', ['id' => bin2hex(random_bytes(16)), 'page' => '/docs', 'views' => 1]);
 * $rows    = $bigQuery->select('page_views', 'page = :page', [':page' => '/docs'], 'id, views');
 * $row     = $bigQuery->selectOne('page_views', 'id = :id', [':id' => $id]);
 * $changed = $bigQuery->update('page_views', ['views' => 2], 'id = :id', [':id' => $id]);
 * $deleted = $bigQuery->delete('page_views', 'id = :id', [':id' => $id]);
 *
 * // Complete SQL statements
 * $totals = $bigQuery->selectExtended(
 *     'SELECT page, SUM(views) AS total FROM page_views WHERE views > :min GROUP BY page ORDER BY total DESC LIMIT 10',
 *     [':min' => 0]
 * );
 */

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Cloud\BigQuery\BigQueryClient;
use Google\Cloud\BigQuery\Exception\JobException;

class GCP_BigQuery
{
    private const REQUEST_TIMEOUT = 30;  // Seconds to wait for one reply from Google.
    private const POLL_TIMEOUT = 10000;  // Milliseconds that Google waits for a result before it replies "not ready".
    private const MAX_POLLS = 5;         // Times to ask again. A statement is cancelled after about two minutes.

    protected string $error = ''; // The last error message, available to the classes that extend this class.
    private BigQueryClient $client;
    private string $dataset;
    private array $columns = []; // The columns of each table that insert() and update() have used.

    /**
     * @param string $projectId Google Cloud project ID. If it is empty, the project in the key file is used.
     * @param string $dataset Dataset for table names that do not include one
     * @param string $location Location of the dataset, such as "us-east1". It can be empty for the US and EU.
     * @param string $keyFile Path of a service account key file. If it is empty, Google's Application Default Credentials
     *  are used, which need no key file on a Google Cloud server.
     */
    public function __construct(
        string $projectId = GCP_PROJECT_ID,
        string $dataset = GCP_BIGQUERY_DATASET,
        string $location = GCP_BIGQUERY_LOCATION,
        string $keyFile = GCP_KEY_FILE
    ) {
        $this->dataset = $dataset;

        try {
            $this->client = $this->createClient($projectId, $location, $keyFile);
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            error_log('GCP BigQuery Connection Error: ' . $this->error);

            // The details are in the PHP error log. Do not pass $e on, because its message can name the key file.
            throw new DatabaseConnectionException('The BigQuery connection failed.');
        }
    }

    protected function createClient(string $projectId, string $location, string $keyFile): BigQueryClient
    {
        if ($projectId === '' && $keyFile === '') {
            throw new InvalidArgumentException('Set GCP_PROJECT_ID, GCP_KEY_FILE, or both.');
        }

        $options = ['requestTimeout' => self::REQUEST_TIMEOUT];

        if ($projectId !== '') {
            $options['projectId'] = $projectId;
        }
        if ($location !== '') {
            $options['location'] = $location;
        }
        if ($keyFile !== '') {
            if (!is_file($keyFile) || !is_readable($keyFile)) {
                throw new InvalidArgumentException("The key file $keyFile does not exist or cannot be read.");
            }
            $options['credentialsFetcher'] = new ServiceAccountCredentials(BigQueryClient::SCOPE, $keyFile);
        }

        return new BigQueryClient($options);
    }

    /**
     * @param string $sql
     * @param array $bind
     * @param bool $entity_decode
     * @return mixed
     *  This method is used to run free-form SQL statements that can't be handled by the included delete, insert, select,
     *  or update methods. If no errors are produced, this method will return an array of records for statements that have
     *  results, such as SELECT and WITH, or the number of affected rows for INSERT, UPDATE, DELETE, and MERGE statements.
     *  Statements that have no results, such as CREATE, ALTER, and DROP, return true. FALSE is returned if the statement
     *  fails.
     *
     *  Bind a list instead of names to use "?" placeholders: $this->run('SELECT * FROM users WHERE id = ?', [5]);
     *
     *  Set $entity_decode = true to decode HTML entities, such as &lt; to <.
     */
    public function run(string $sql, array $bind = [], bool $entity_decode = false): mixed
    {
        return $this->attempt($sql, fn() => $this->execute($sql, $bind, [], $entity_decode));
    }

    /**
     * @param string $table
     * @param string $where
     * @param array $bind
     * @param string $fields
     * @param bool $entity_decode
     * @return mixed
     *
     *  Example #1 - Return All.
     *  $results = $this->select("table_name");
     *
     *  Example #2 - Prepared statement.
     *  $results = $this->select("table_name", "FName LIKE :search", [":search" => "%$search"], "FName, LName");
     *
     *  One or more records are returned as array of array. If no records are found, an empty array is returned.
     *  FALSE is returned if the query fails.
     */
    public function select(string $table, string $where = "", array $bind = [], string $fields = "*", bool $entity_decode = false): mixed
    {
        $sql = sprintf('SELECT %s FROM %s', $fields, $table);

        if (!empty($where)) {
            $sql .= " WHERE $where";
        }

        return $this->run($sql, $bind, $entity_decode);
    }

    /**
     * @param string $table
     * @param string $where
     * @param array $bind
     * @param string $fields
     * @param bool $entity_decode
     * @return mixed
     *
     *  Use this method in place of select() when you want to return a single record.
     *
     *  This method functions identically as select() except it returns the results as a single array
     *  and will LIMIT the results to the first record found. FALSE is returned if there is no match or the query fails.
     */
    public function selectOne(string $table, string $where = "", array $bind = [], string $fields = "*", bool $entity_decode = false): mixed
    {
        $sql = sprintf('SELECT %s FROM %s', $fields, $table);

        if (!empty($where)) {
            $sql .= " WHERE $where";
        }

        $records = $this->run("$sql LIMIT 1", $bind, $entity_decode);

        return is_array($records) ? ($records[0] ?? false) : false;
    }

    /**
     * @param string $sql
     * @param array $bind
     * @param bool $entity_decode
     * @return mixed
     *
     *  Use this method when complex SQL statements are required, like table JOINS.
     *
     *  Example:
     *  $sql = "select * from users u join preferences p on p.user_id = u.id where p.role = :role";
     *  $results = $this->selectExtended($sql, [':role' => 'admin']);
     *
     *  The return values are the same as for run().
     */
    public function selectExtended(string $sql, array $bind = [], bool $entity_decode = false): mixed
    {
        return $this->run($sql, $bind, $entity_decode);
    }

    /**
     * @param string $table
     * @param array $info
     * @return mixed
     *
     *  If no errors are produced, this method will return the number of rows added, which is 1. FALSE is returned if the
     *  query fails. Keys of $info that are not column names are dropped without a warning.
     *
     *  $this->insert("table_name", ["FName" => "John", "LName" => "Doe", "Age" => 26]);
     */
    public function insert(string $table, array $info): mixed
    {
        return $this->attempt("INSERT INTO $table", function () use ($table, $info) {
            $names = [];
            $parameters = [];

            foreach ($this->filter($table, $info) as $i => $column) {
                $names[] = "`{$column['name']}`";
                $parameters["insert_$i"] = $this->toParameter($info[$column['name']], $column);
            }

            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES (@%s)',
                $table,
                implode(', ', $names),
                implode(', @', array_keys($parameters))
            );

            return $this->execute($sql, [], $parameters);
        });
    }

    /**
     * @param string $table
     * @param array $info
     * @param string $where
     * @param array $bind
     * @return mixed
     *
     *  If no errors are produced, this method will return the number of rows that match $where. FALSE is returned if the
     *  query fails. Keys of $info that are not column names are dropped without a warning. BigQuery requires a $where. To
     *  update every row, use "true".
     *
     *  $this->update("table_name", ["Age" => 24], "FName = :fname", [":fname" => "Jane"]);
     */
    public function update(string $table, array $info, string $where, array $bind = []): mixed
    {
        return $this->attempt("UPDATE $table WHERE $where", function () use ($table, $info, $where, $bind) {
            $set = [];
            $parameters = [];

            foreach ($this->filter($table, $info) as $i => $column) {
                $set[] = "`{$column['name']}` = @update_$i";
                $parameters["update_$i"] = $this->toParameter($info[$column['name']], $column);
            }

            return $this->execute(sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $set), $where), $bind, $parameters);
        });
    }

    /**
     * @param string $table
     * @param string $where
     * @param array $bind
     * @return bool
     *
     *  If no errors are produced, this method will return TRUE, even when no record matched. FALSE is returned if the
     *  query fails. BigQuery requires a $where. To delete every row, use "true".
     *
     *  $this->delete("table_name", "LName = :lname", [":lname" => "Smith"]);
     */
    public function delete(string $table, string $where, array $bind = []): bool
    {
        return $this->run(sprintf('DELETE FROM %s WHERE %s', $table, $where), $bind) !== false;
    }

    /**
     * Call $action and return its result. If it fails, log the reason and return false.
     */
    private function attempt(string $sql, callable $action): mixed
    {
        $this->error = '';

        try {
            return $action();
        } catch (Exception $e) {
            if ($e instanceof JobException) {
                $this->cancel($e);
            }

            // Google sends its errors as JSON. Keep only the message.
            $details = json_decode($e->getMessage(), true);
            $this->error = $details['error']['message'] ?? $details['error_description'] ?? $e->getMessage();
            error_log('GCP BigQuery Error: ' . $this->error . ' | SQL: ' . trim($sql));
            return false;
        }
    }

    /**
     * Stop a statement that took too long, so that it does not finish after this class has reported a failure.
     */
    private function cancel(JobException $e): void
    {
        try {
            $e->getJob()->cancel();
        } catch (Exception $cancelError) {
            error_log('GCP BigQuery: Could not cancel a statement: ' . $cancelError->getMessage());
        }
    }

    /**
     * @param string $sql
     * @param array $bind Values from the caller
     * @param array $parameters Values that insert() and update() have already converted, by name
     * @param bool $entity_decode
     * @return array|int|bool
     */
    private function execute(string $sql, array $bind, array $parameters = [], bool $entity_decode = false): array|int|bool
    {
        $positional = $bind !== [] && array_is_list($bind);

        if ($positional && $parameters !== []) {
            throw new InvalidArgumentException('update() needs named placeholders, such as :id, and not "?".');
        }

        foreach ($bind as $name => $value) {
            $parameters[$positional ? $name : ltrim((string) $name, ':@')] = $this->toParameter($value);
        }

        $options = [];

        if ($parameters !== []) {
            $options['parameterMode'] = $positional ? 'positional' : 'named';

            foreach ($parameters as $name => $parameter) {
                $options['queryParameters'][] = $positional ? $parameter : ['name' => (string) $name] + $parameter;
            }
        }

        if (!$positional) {
            $sql = $this->convertPlaceholders($sql, $parameters);
        }

        $query = $this->client->query($sql, ['configuration' => ['query' => $options]]);

        if ($this->dataset !== '') {
            $query->defaultDataset($this->client->dataset($this->dataset));
        }

        // Raw results are converted in fromBigQuery(), because the library returns objects that Views cannot display.
        $results = $this->client->runQuery($query, [
            'timeoutMs' => self::POLL_TIMEOUT,
            'maxRetries' => self::MAX_POLLS,
            'returnRawResults' => true,
            'formatOptions.useInt64Timestamp' => true,
        ]);
        $info = $results->info();

        // INSERT, UPDATE, DELETE, and MERGE
        if (isset($info['numDmlAffectedRows'])) {
            return (int) $info['numDmlAffectedRows'];
        }

        // CREATE, ALTER, DROP, and so on have no result. They can change a table, so forget the columns.
        if (!isset($info['totalRows']) || empty($info['schema']['fields'])) {
            $this->columns = [];
            return true;
        }

        $records = [];

        foreach ($results->rows() as $row) {
            $record = [];
            foreach ($info['schema']['fields'] as $column) {
                $record[$column['name']] = $this->fromBigQuery($row[$column['name']], $column);
            }
            $records[] = $record;
        }

        if ($entity_decode) {
            array_walk_recursive($records, fn(&$item) => $item = is_string($item) ? htmlspecialchars_decode($item) : $item);
        }

        return $records;
    }

    /**
     * Change :name to BigQuery's @name, for the names in $parameters. Quoted text and comments are not changed.
     */
    private function convertPlaceholders(string $sql, array $parameters): string
    {
        $quoted = <<<'REGEX'
            '''(?:\\.|(?!''').)*+''' | """(?:\\.|(?!""").)*+""" | '(?:\\.|[^'\\])*+' | "(?:\\.|[^"\\])*+" | `[^`]*+`
            | --[^\n]*+ | \#[^\n]*+ | /\*.*?\*/
            REGEX;

        $converted = preg_replace_callback(
            "~(?:$quoted)(*SKIP)(*FAIL) | (?<![\\w:@]):([A-Za-z_]\\w*+)~sx",
            fn($match) => isset($parameters[$match[1]]) ? '@' . $match[1] : $match[0],
            $sql
        );

        return $converted ?? throw new InvalidArgumentException('The placeholders in the SQL could not be read.');
    }

    /**
     * @param string $table
     * @param array $info
     * @return array
     *
     *  Automated table binding. Returns the columns of the table that are keys of $info, with their types.
     */
    private function filter(string $table, array $info): array
    {
        if (!isset($this->columns[$table])) {
            // Split "project.dataset.table". The project and the dataset are optional.
            $parts = array_reverse(explode('.', str_replace('`', '', trim($table)), 3));
            $dataset = $this->client->dataset($parts[1] ?? $this->dataset, $parts[2] ?? null);

            // Reading the description of a table is free, and does not run a query.
            $this->columns[$table] = $dataset->table($parts[0])->info()['schema']['fields'] ?? [];
        }

        $columns = array_filter($this->columns[$table], fn($column) => array_key_exists($column['name'], $info));

        if ($columns === []) {
            throw new InvalidArgumentException("None of the keys match a column of $table.");
        }

        return array_values($columns);
    }

    /**
     * Convert a PHP value to a query parameter.
     *
     * @param mixed $value
     * @param array|null $column The column that the value is for. If it is not known, the type comes from the PHP value.
     * @return array
     */
    private function toParameter(mixed $value, ?array $column = null): array
    {
        // ARRAY
        if ($column === null ? is_array($value) : ($column['mode'] ?? '') === 'REPEATED') {
            if ($column !== null) {
                unset($column['mode']);
            }
            if ($value !== null && (!is_array($value) || !array_is_list($value))) {
                throw new InvalidArgumentException('An ARRAY needs a list of values.');
            }

            $items = array_map(fn($item) => $this->toParameter($item, $column), $value ?? []);
            $itemType = $items[0]['parameterType'] ?? $this->toParameter(null, $column)['parameterType'];

            return [
                'parameterType' => ['type' => 'ARRAY', 'arrayType' => $itemType],
                'parameterValue' => ['arrayValues' => array_column($items, 'parameterValue')],
            ];
        }

        $type = match (true) {
            $column !== null => $column['type'],
            is_bool($value) => 'BOOL',
            is_int($value) => 'INT64',
            is_float($value) => 'FLOAT64',
            $value instanceof DateTimeInterface => 'TIMESTAMP',
            default => 'STRING',
        };

        // The description of a table uses BigQuery's older type names.
        $type = ['INTEGER' => 'INT64', 'FLOAT' => 'FLOAT64', 'BOOLEAN' => 'BOOL', 'RECORD' => 'STRUCT'][$type] ?? $type;

        if ($type === 'STRUCT') {
            $types = [];
            $values = [];

            foreach ($column['fields'] as $field) {
                $parameter = $this->toParameter($value[$field['name']] ?? null, $field);
                $types[] = ['name' => $field['name'], 'type' => $parameter['parameterType']];
                $values[$field['name']] = $parameter['parameterValue'];
            }

            return [
                'parameterType' => ['type' => 'STRUCT', 'structTypes' => $types],
                'parameterValue' => $value === null ? ['value' => null] : ['structValues' => $values],
            ];
        }

        return ['parameterType' => ['type' => $type], 'parameterValue' => ['value' => $this->toText($value, $type)]];
    }

    /**
     * BigQuery receives every value as text.
     */
    private function toText(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(match ($type) {
                'DATE' => 'Y-m-d',
                'TIME' => 'H:i:s.u',
                'DATETIME' => 'Y-m-d H:i:s.u',
                default => 'Y-m-d H:i:s.uP',
            });
        }

        if ($type === 'JSON' && !is_string($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR);
        }

        if (!is_scalar($value) && !$value instanceof Stringable) {
            throw new InvalidArgumentException('A value of type ' . get_debug_type($value) . " cannot be used as $type.");
        }

        return match (true) {
            $type === 'BOOL' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false',
            $type === 'BYTES' => base64_encode((string) $value),
            is_bool($value) => $value ? '1' : '0',
            // Unlike (string), json_encode() keeps every digit.
            is_float($value) && is_finite($value) => json_encode($value),
            default => (string) $value,
        };
    }

    /**
     * Convert a value from BigQuery, which sends almost everything as text, to a PHP value.
     */
    private function fromBigQuery(mixed $value, array $column): mixed
    {
        if (($column['mode'] ?? '') === 'REPEATED') {
            unset($column['mode']);
            return array_map(fn($item) => $this->fromBigQuery($item['v'], $column), $value ?? []);
        }

        if ($value === null) {
            return null;
        }

        switch ($column['type']) {
            case 'INTEGER':
            case 'INT64':
                return (int) $value;

            case 'FLOAT':
            case 'FLOAT64':
                return match ($value) {
                    'NaN' => NAN,
                    'Infinity' => INF,
                    '-Infinity' => -INF,
                    default => (float) $value,
                };

            case 'BOOLEAN':
            case 'BOOL':
                return $value === 'true' || $value === true;

            case 'BYTES':
                return base64_decode($value);

            case 'DATETIME':
                return str_replace('T', ' ', $value);

            case 'TIMESTAMP':
                // Microseconds since 1970
                $seconds = intdiv((int) $value, 1000000);
                $micros = (int) $value % 1000000;
                if ($micros < 0) {
                    $seconds--;
                    $micros += 1000000;
                }
                return gmdate('Y-m-d H:i:s', $seconds) . ($micros ? sprintf('.%06d', $micros) : '') . '+00:00';

            case 'RECORD':
            case 'STRUCT':
                $record = [];
                foreach ($column['fields'] as $i => $field) {
                    $record[$field['name']] = $this->fromBigQuery($value['f'][$i]['v'], $field);
                }
                return $record;

            default:
                return $value;
        }
    }
}
