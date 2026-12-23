<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * A PDO Abstraction for common CRUD statements with auto-column binding.
 * For use with MySQL for example.
 *
 * AI GUIDANCE
 * - Every Model in /app/models/ extends this class and calls its methods directly: $this->select('users').
 * - Pass every value as a bound parameter. $table, $where, $fields, and the keys of $info are placed in the SQL
 *   unchanged, so never take them from a request.
 * - SQL errors do not throw an exception. The method returns false, $this->error holds the message, and the message goes
 *   to the PHP error log. The bound values are not logged, because they can be private.
 * - A failed connection throws a DatabaseConnectionException. App.php catches it and displays /app/views/errors/500.php.
 * - Results are returned exactly as they are stored. Escape them with htmlspecialchars() when you display them.
 * - insert(), update(), and delete() accept one table at a time. For joins, sorting, or limits, use selectExtended().
 * - For a transaction, use PDO's beginTransaction(), commit(), and rollBack(). Check each result with === false and
 *   call rollBack() yourself, because an SQL error does not undo a transaction.
 * - The connection is persistent, so PHP reuses it for later requests. Always finish a transaction.
 * - Many Models depend on these return values. Do not change them without checking every Model.
 * - See /app/models/README.md for a table of return values, and /app/core/README.md for the other core files.
 */

/**
 * Thrown when the database connection fails. The message has no connection details, so that it is safe to display.
 */
class DatabaseConnectionException extends RuntimeException {}

class Model extends PDO {

    protected string $error = ''; // The last error message, available to the Models that extend this class.
    private $sql;
    private $bind;
    private $errorCallbackFunction;
    private $errorMsgFormat;
    private $errorCssPath = 'model_error.css'; // Styles to pretty up the custom error output.

    public function __construct()
    {
        $dsn = sprintf('%s:host=%s;dbname=%s', DB_DRIVER, DB_HOSTNAME, DB_DATABASE);
        $options = [
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_ERRMODE    => PDO::ERRMODE_EXCEPTION,
        ];

        try {
            parent::__construct($dsn, DB_USERNAME, DB_PASSWORD, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            error_log('DB Model Connection Error: ' . $this->error, 0);

            // The details are in the PHP error log. Do not pass $e on, because its message can name the user and host.
            throw new DatabaseConnectionException('The database connection failed.');
        }
    }

    /**
     * @param string $sql
     * @param array $bind
     * @param bool $entity_decode
     * @return mixed
     *  This method is used to run free-form SQL statements that can't be handled by the included delete, insert, select,
     *  or update methods. If no SQL errors are produced, this method will return the number of affected rows for
     *  DELETE and UPDATE statements, the last insert ID for INSERT statements, or an array of records for SELECT,
     *  WITH, DESCRIBE, and PRAGMA statements. Statements that have no results, such as CREATE, ALTER, and DROP, return
     *  true. FALSE is returned if the statement fails.
     *
     * Results are returned as stored. Set $entity_decode = true to decode HTML entities, such as &lt; to <.
     */
    public function run(string $sql, array $bind = [], bool $entity_decode = false): mixed
    {
        $this->sql   = trim($sql);
        $this->bind  = $this->cleanup($bind);
        $this->error = "";

        try {
            $pdostmt = $this->prepare($this->sql);
            if ($pdostmt->execute($this->bind) !== false) {
                $sqlType = strtolower(strtok($this->sql, ' '));

                switch ($sqlType) {
                    case 'with':
                    case 'select':
                    case 'describe':
                    case 'pragma':
                        $results = $pdostmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($entity_decode) {
                        array_walk_recursive($results, fn(&$item) => $item = is_string($item) ? htmlspecialchars_decode($item) : $item);
                    }
                    return $results;

                    case 'delete':
                    case 'update':
                        return $pdostmt->rowCount();

                    case 'insert':
                        return $this->lastInsertId();

                    default:
                        // CREATE, ALTER, DROP, and so on have no result columns, so report success.
                        return $pdostmt->columnCount() === 0;
                }
            }
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            error_log('DB Model SQL Error: ' . $this->error . ' | SQL: ' . $this->sql);
            $this->debug();
            return false;
        }

        return false;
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
     *  Example #2 - Where condition.
     *  $results = $this->select("table_name", "Gender = 'male'");
     *
     *  Example #3 - Prepared statement.
     *  $search = "John"; - String to find.
     *
     *  Where clause variable bindings:
     *  $bind = array(
     *       ":search" => "%$search"
     *  );
     *
     *  $results = $this->select("table_name", "FName LIKE :search", $bind);
     *
     *  One or more records are returned as array of array. If no records are found, an empty array is returned.
     *  FALSE is returned if the query fails.
     *  Results are returned as stored. Set $entity_decode = true to decode HTML entities, such as &lt; to <.
     */
    public function select(string $table, string $where = "", array $bind = [], string $fields = "*", bool $entity_decode = false): mixed
    {
        // Build the SQL query
        $sql = sprintf('SELECT %s FROM %s', $fields, $table);

        if (!empty($where)) {
            $sql .= " WHERE $where";
        }

        $sql .= ";";

        // Execute the query and retrieve the data
        $data = $this->run($sql, $bind, $entity_decode);

        if ($data === false) {
            return false; // If $data is false, return false
        }

        // No matching records. Return an empty list so that callers can loop over it safely.
        if ($data === []) {
            return [];
        }

        // Both single and multiple records should be returned as array(array).
        if (is_array($data)) {
            // Check if $data contains sub-arrays
            if (!is_array(reset($data))) {
                // If not, wrap $data in an array
                $data = [$data];
            }
            return $data; // Return $data as is (already array(array))
        }

        // In case $data doesn't meet any condition, default to false
        return false;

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
        // Build the SQL query with LIMIT 1
        $sql = sprintf('SELECT %s FROM %s', $fields, $table);

        if (!empty($where)) {
            $sql .= " WHERE $where";
        }

        $sql .= " LIMIT 1;";

        // Execute the query and retrieve the data
        $record = $this->run($sql, $bind, $entity_decode);

        // Ensure we return a single array or false.
        if (is_array($record) && !empty($record) && isset($record[0]) && is_array($record[0])) {
            return $record[0];
        }
        return false;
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
     *  $sql = "select * from users u join preferences p on p.user_id = u.id where p.role = :role ";
     *  $bind = array (':role' => 'admin');
     *  $results = $this->selectExtended($sql, $bind);
     *
     *  Results are returned as stored. Set $entity_decode = true to decode HTML entities, such as &lt; to <.
     */
    public function selectExtended(string $sql, array $bind = [], bool $entity_decode = false): mixed
    {
        $data = $this->run($sql, $bind, $entity_decode);

        // An empty list means no matching records, so return it unchanged.
        if ($data !== false && $data !== []) {
            if (!isset($data[0]) || !is_array($data[0])) {
                // Wrap single record inside an array
                $data = [$data];
            }
        }

        return $data;
    }


    /**
     * @param string $table
     * @param array $info
     * @return mixed
     *
     *  If no SQL errors are produced, this method will return the last insert ID as a string. It is "0" for a table
     *  without an auto-increment column. FALSE is returned if the query fails. Keys of $info that are not column names
     *  are dropped without a warning.
     *
     *  Column Names and Values to Insert:
     *  $insert = array(
     *       "FName" => "John",
     *       "LName" => "Doe",
     *       "Age" => 26,
     *       "Gender" => "male"
     *  );
     *  $this->insert("table_name", $insert);
     */
    public function insert(string $table, array $info): mixed
    {
        $fields = $this->filter($table, $info);

        $columns = implode(', ', $fields);
        $placeholders = implode(', :', $fields);
        $sql = sprintf("INSERT INTO %s (%s) VALUES (:%s);", $table, $columns, $placeholders);

        $bind = array_map(fn($field) => $info[$field], $fields);
        $bind = array_combine(array_map(fn($field) => ":$field", $fields), $bind);

        return $this->run($sql, $bind);
    }


    /**
     * @param string $table
     * @param array $info
     * @param string $where
     * @param array $bind
     * @return mixed
     *
     *  If no SQL errors are produced, this method will return the number of rows changed by the UPDATE statement. It is 0
     *  when the new values equal the old ones. FALSE is returned if the query fails. Keys of $info that are not column
     *  names are dropped without a warning.
     *
     * Column Name and Value to update:
     *  $update = array(
     *       "Age" => 24
     *  );
     *
     *  Where clause variable bindings:
     *  $bind = array(
     *       ":fname" => "Jane",
     *       ":lname" => "Doe"
     *  );
     *
     *  $this->update("table_name", $update, "FName = :fname AND LName = :lname", $bind);
     */
    public function update(string $table, array $info, string $where, array $bind = []): mixed
    {
        $fields = $this->filter($table, $info);

        $setClause = implode(', ', array_map(fn($field) => "$field = :update_$field", $fields));
        $sql = sprintf("UPDATE %s SET %s WHERE %s;", $table, $setClause, $where);

        // Merge the existing bind parameters with the new ones for the update
        $updateBind = array_combine(
            array_map(fn($field) => ":update_$field", $fields),
            array_map(fn($field) => $info[$field], $fields)
        );

        $bind = array_merge($this->cleanup($bind), $updateBind);

        return $this->run($sql, $bind);
    }


    /**
     * @param string $table
     * @param string $where
     * @param array $bind
     * @return bool
     *
     *  If no SQL errors are produced, this method will return TRUE, even when no record matched. FALSE is returned if
     *  the query fails.
     *
     *  Method #1
     *  $this->delete("table_name", "Age < 30");
     *
     *  Method #2 w/Prepared Statement
     *
     *  Where clause variable bindings:
     *  $bind = array(
     *       ":lname" => "Smith"
     *  )
     *
     *  $this->delete("table_name", "LName = :lname", $bind);
     */
    public function delete(string $table, string $where, array $bind = []): bool
    {
        $sql = sprintf("DELETE FROM %s WHERE %s;", $table, $where);
        $bind = $this->cleanup($bind);

        return $this->run($sql, $bind) !== false;
    }

    /**
     * @param string $table
     * @param array $info
     * @return array
     *
     *  Automated table binding. Returns the keys of $info that are columns of the table.
     */
    private function filter(string $table, array $info): array
    {
        $driver = $this->getAttribute(PDO::ATTR_DRIVER_NAME);
        $key = '';
        $sql = '';

        switch ($driver) {
            case 'sqlite':
                $sql = "PRAGMA table_info('$table');";
                $key = 'name';
                break;
            case 'mysql':
            case 'mysqli':
                $sql = "DESCRIBE $table;";
                $key = 'Field';
                break;
            default:
                $sql = "SELECT column_name FROM information_schema.columns WHERE table_name = '$table';";
                $key = 'column_name';
                break;
        }

        $list = $this->run($sql);
        if ($list !== false) {
            $fields = array_column($list, $key);
            return array_values(array_intersect($fields, array_keys($info)));
        }

        return [];
    }


    /**
     * @param mixed $bind
     * @return array
     *
     *  Ensure we have an array to work with.
     */
    private function cleanup(mixed $bind): array
    {
        if (is_array($bind)) {
            return $bind;
        }

        return !empty($bind) ? [$bind] : [];
    }


    /**
     * setErrorCallbackFunction()
     * 
     * The error message can then be displayed, emailed, etc within the callback function.
     *
     * Example:
     *
     * function myErrorHandler($error) {
     * }
     *
     * $this->setErrorCallbackFunction("myErrorHandler");
     *
     * Text Version
     * $this->setErrorCallbackFunction("myErrorHandler", "text");
     *
     * Internal/Built-In PHP Function
     * $this->setErrorCallbackFunction("echo");
     *
     * Function of Your Own
     * $this->setErrorCallbackFunction(function (string $message): void { error_log($message); }, "text");
     *
     * AI GUIDANCE: use this only while debugging, because the message contains the SQL statement and its values. Errors
     * are always written to the PHP error log, with or without a callback function.
     *
     * @param callable|string $errorCallbackFunction A function, or the name of a function or of a method of this class.
     * @param string $errorMsgFormat "html" or "text"
     */
    public function setErrorCallbackFunction(callable|string $errorCallbackFunction, string $errorMsgFormat = "html"): void
    {
        if (is_string($errorCallbackFunction)) {
            // "echo" and "print" are not functions in PHP, so they cannot be called by name.
            if (in_array(strtolower($errorCallbackFunction), ["echo", "print"])) {
                $errorCallbackFunction = "print_r";
            }

            // The name can also be a method of this class, such as "basicCallbackFunction".
            if (method_exists($this, $errorCallbackFunction)) {
                $errorCallbackFunction = [$this, $errorCallbackFunction];
            }
        }

        if (is_callable($errorCallbackFunction)) {
            $this->errorCallbackFunction = $errorCallbackFunction;

            $this->errorMsgFormat = in_array(strtolower($errorMsgFormat), ["html", "text"]) ? strtolower($errorMsgFormat) : "html";
        }
    }


    /**
     * @return void
     *
     *  A better PDO debugger, just because.
     */
    private function debug(): void
    {
        // If no other error handler is defined, then use this.
        if (empty($this->errorCallbackFunction)) {
            return;
        }

        $error = [
            "Error" => $this->error,
            "SQL Statement" => $this->sql ?? null,
            "Bind Parameters" => !empty($this->bind) ? trim(print_r($this->bind, true)) : null,
        ];

        // Capture the first relevant backtrace entry
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        foreach ($backtrace as $info) {
            if (isset($info["file"]) && $info["file"] !== __FILE__) {
                $error["Backtrace"] = sprintf('%s at line %d', $info["file"], $info["line"]);
                break;
            }
        }

        // Prepare the error message
        $msg = $this->prepareErrorMessage($error);

        // Call the error callback function
        call_user_func($this->errorCallbackFunction, $msg);
    }

    /**
     * @param array $error
     * @return string
     */
    private function prepareErrorMessage(array $error): string
    {
        $msg = "";

        if ($this->errorMsgFormat === "html") {
            // Escape the values, because they can contain text that came from a visitor.
            $error = array_map(fn($val) => $val === null ? null : htmlspecialchars($val), $error);
            $error["Bind Parameters"] = !empty($error["Bind Parameters"]) ? "<pre>{$error["Bind Parameters"]}</pre>" : null;

            $cssPath = __DIR__ . '/' . $this->errorCssPath;
            if (file_exists($cssPath)) {
                $css = trim(file_get_contents($cssPath));
                $msg .= "<style type=\"text/css\">\n$css\n</style>";
            }

            $msg .= '<div class="db-error"><h3>SQL Error</h3>';
            foreach ($error as $key => $val) {
                if ($val !== null) {
                    $msg .= "<label>$key:</label> $val";
                }
            }
            $msg .= '</div>';
        } elseif ($this->errorMsgFormat === "text") {
            $msg .= "SQL Error\n" . str_repeat("-", 50);
            foreach ($error as $key => $val) {
                if ($val !== null) {
                    $msg .= "\n\n$key:\n$val";
                }
            }
        }

        return $msg;
    }


    /**
     * @param $msg
     * @return void
     *
     * Example Callback Function.
     */
    public function basicCallbackFunction($msg) {
        print_r($msg);
    }
}