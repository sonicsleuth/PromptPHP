<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Using Google Cloud BigQuery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Using Google Cloud BigQuery</h2>
<p>
    BigQuery is Google Cloud's data warehouse: a database made for running reports on very large tables. To learn more, see
    <a href="https://cloud.google.com/bigquery" target="_blank" rel="noopener">https://cloud.google.com/bigquery</a>.
</p>
<p>
    PromptPHP includes a BigQuery Model, <strong>GCP_BigQuery</strong>, located at
    <strong>/app/core/plugins/GCP_BigQuery.php</strong>. It is loaded in <strong>/app/init.php</strong>, so you can use it
    in any Controller. Its methods have the same names and arguments as the <a href="/docs#models">base Model</a>, which
    works with MySQL.
</p>
<p>
    <strong>Important:</strong> BigQuery does not replace MySQL. Each statement can take a second or more, and Google can
    charge for the data it reads. Use BigQuery for reports and analysis, and MySQL for the data your pages need every time
    they load.
</p>

<h3>Requirements</h3>
<ul>
    <li>A Google Cloud project with billing turned on. Without billing, you can select records, but not insert, update, or
        delete them.</li>
    <li>A BigQuery dataset, which is a named group of tables.</li>
    <li>A service account, which is a Google Cloud account for an application, with the
        <a href="https://docs.cloud.google.com/bigquery/docs/access-control" target="_blank" rel="noopener">roles</a>
        “BigQuery Job User” and “BigQuery Data Editor”.</li>
    <li>A key file for that service account, in JSON format.</li>
    <li>The Composer packages. To install them, run <strong>docker compose exec php composer install</strong>.</li>
</ul>

<h3>Configuration</h3>
<p>
    Create a directory named <strong>.gcp</strong> in the project root, and save your key file in it as
    <strong>key.json</strong>. Then add your values to the <strong>.env</strong> file in the project root. If you do not
    have this file, copy <strong>.env-example</strong> and name the copy .env.
</p>
<pre><code class="language-text">GCP_PROJECT_ID=your_project_id
GCP_BIGQUERY_DATASET=your_dataset_name
GCP_BIGQUERY_LOCATION=US
GCP_KEY_FILE=/srv/app/.gcp/key.json
</code></pre>
<br>
<ul>
    <li><strong>GCP_BIGQUERY_DATASET</strong> is used for every table name that does not include a dataset.</li>
    <li><strong>GCP_BIGQUERY_LOCATION</strong> must match the location of your dataset, such as US, EU, or us-east1.</li>
    <li><strong>GCP_KEY_FILE</strong> is the path inside the Docker container, where the project root is /srv/app. On a
        Google Cloud server that has its own service account, leave it empty.</li>
</ul>
<br>
<p>
    Then apply the changes by running <strong>docker compose up -d</strong> in the project root.
</p>
<p>
    <strong>Important:</strong> Keep your key file secret. Git ignores the .gcp directory and the .env file, so they are not
    saved in your repository. Never put the key file in <strong>/public/</strong>, where anyone could download it.
</p>

<h3>Creating a Model</h3>
<p>
    The examples on this page use a table of page views. To create it, run this SQL in the BigQuery console:
</p>
<pre><code class="language-text">CREATE TABLE your_dataset_name.page_views (
    id STRING NOT NULL,
    page STRING NOT NULL,
    views INT64,
    viewed_at TIMESTAMP
);
</code></pre>
<br>
<p>
    Extend <strong>GCP_BigQuery</strong> in the same way that a MySQL Model extends the base Model. For example, create
    <strong>/app/models/PageView.php</strong>:
</p>
<pre><code class="language-php">&lt;?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

class PageView extends GCP_BigQuery
{
    public function getPopularPages()
    {
        // Get the records that match a condition.
        $bind = [":views" => 100];
        return $this->select("page_views", "views > :views", $bind, "page, views");
    }

    public function addPageView($page)
    {
        // BigQuery does not create IDs, so create one first.
        $data = [
            "id"        => bin2hex(random_bytes(16)),
            "page"      => $page,
            "views"     => 1,
            "viewed_at" => new DateTime()
        ];
        return $this->insert("page_views", $data);
    }
}
</code></pre>
<br>
<p>Then load it in your Controller:</p>
<pre><code class="language-php">$pageViewModel = $this->model('PageView');
$pages = $pageViewModel->getPopularPages();
</code></pre>
<br>
<p>
    You can also use the plugin directly in a Controller, without creating a Model:
</p>
<pre><code class="language-php">$bigQuery = new GCP_BigQuery();
$pages = $bigQuery->select('page_views');
</code></pre>

<h3>Selecting Records</h3>
<p>
    There are three methods for selecting records: <strong>select()</strong>, <strong>selectOne()</strong>, and
    <strong>selectExtended()</strong>. In the examples below, $pageViewModel is an instance of the PageView Model, and the
    output is simplified.
</p>
<p>
    <strong>select()</strong> - Use this method to return multiple records. The last argument lists the columns to return.
    For example:
</p>
<pre><code class="language-php">// Use select() to return multiple records.
$bind = [':views' => 100];
$pages = $pageViewModel->select('page_views', 'views > :views', $bind, 'page, views');
print_r($pages);
// OUTPUT:
[
    ['page' => '/docs', 'views' => 250],
    ['page' => '/docs/redis', 'views' => 120],
]

// Loop through the records.
foreach ($pages as $page) {
    echo $page['page'] . ": " . $page['views'] . "\r\n";
}
// OUTPUT:
/docs: 250
/docs/redis: 120
</code></pre>
<br>
<p>
    <strong>selectOne()</strong> - Use this method to return a single record. It returns false if there is no match. For
    example:
</p>
<pre><code class="language-php">// Use selectOne() to return a single record.
$bind = [':page' => '/docs'];
$page = $pageViewModel->selectOne('page_views', 'page = :page', $bind, 'page, views');
print_r($page);
// OUTPUT:
['page' => '/docs', 'views' => 250]
</code></pre>
<br>
<p>
    <strong>selectExtended()</strong> - Use this method when you need a complete SQL statement, such as a table JOIN or a
    total. For example:
</p>
<pre><code class="language-php">// Use selectExtended() to run custom SQL.
$sql = 'SELECT page, SUM(views) AS total
        FROM page_views
        WHERE viewed_at >= :start
        GROUP BY page
        ORDER BY total DESC
        LIMIT 10';
$bind = [':start' => new DateTime('2026-01-01')];
$totals = $pageViewModel->selectExtended($sql, $bind);
print_r($totals);
// OUTPUT:
[
    ['page' => '/docs', 'total' => 4300],
    ['page' => '/docs/redis', 'total' => 1950],
]
</code></pre>
<br>
<p>
    <strong>Note:</strong> The SQL is GoogleSQL, which differs from MySQL in places. See the
    <a href="https://docs.cloud.google.com/bigquery/docs/reference/standard-sql/query-syntax" target="_blank" rel="noopener">GoogleSQL
    query syntax</a>.
</p>

<h3>Inserting, Updating, and Deleting Records</h3>
<p>
    <strong>insert()</strong> - Returns the number of records added. For example:
</p>
<pre><code class="language-php">$id = bin2hex(random_bytes(16));

$data = ['id' => $id, 'page' => '/docs', 'views' => 1];
$added = $pageViewModel->insert('page_views', $data);
echo $added; // Output: 1
</code></pre>
<br>
<p>
    <strong>update()</strong> - Returns the number of records that match the condition. For example:
</p>
<pre><code class="language-php">$data = ['views' => 2];
$updated = $pageViewModel->update('page_views', $data, 'id = :id', [':id' => $id]);
echo $updated; // Output: 1
</code></pre>
<br>
<p>
    <strong>delete()</strong> - Returns true if the statement ran, even when no record matched. For example:
</p>
<pre><code class="language-php">$pageViewModel->delete('page_views', 'id = :id', [':id' => $id]);
</code></pre>
<br>
<p>
    <strong>Important:</strong> When you insert or update a record, the keys of the data array are mapped to the table's
    column names, and each value is converted to the type of its column. Any key that does not match a column name is
    dropped.
</p>

<h3>Running Other SQL Statements</h3>
<p>
    <strong>run()</strong> - Use this method for any other statement. It returns a list of records for a SELECT, the number
    of records for an INSERT, UPDATE, DELETE, or MERGE, and true for a statement without results, such as CREATE TABLE. For
    example:
</p>
<pre><code class="language-php">$pageViewModel->run('ALTER TABLE page_views ADD COLUMN country STRING');
</code></pre>

<h3>Passing Values</h3>
<p>
    Pass every value as a bound parameter, as in the examples above. Never put a value from a visitor in the SQL text, a
    table name, or a column name.
</p>
<ul>
    <li>Write a placeholder as <strong>:name</strong>, or as <strong>@name</strong>, which is Google's own format.</li>
    <li>In a condition or custom SQL, the PHP type matters. For a number column, pass 5 and not '5'.</li>
    <li>To match a list of values, pass an array and use UNNEST:</li>
</ul>
<pre><code class="language-php">$bind = [':pages' => ['/docs', '/docs/redis']];
$pages = $pageViewModel->select('page_views', 'page IN UNNEST(:pages)', $bind);
</code></pre>

<h3>Differences from the Base Model</h3>
<ul>
    <li><strong>No automatic IDs:</strong> insert() returns the number of records added, not the last insert ID.</li>
    <li><strong>Matched records are counted:</strong> update() counts every record that matches, even when the new values
        equal the old ones.</li>
    <li><strong>Values keep their type:</strong> whole numbers, decimals (FLOAT64), and true or false values are returned as
        PHP numbers and booleans. NUMERIC values are returned as text, so that no digits are lost.</li>
    <li><strong>Times are in UTC:</strong> a TIMESTAMP is returned as text, such as 2026-01-31 14:30:00+00:00.</li>
    <li><strong>Structured columns:</strong> ARRAY and STRUCT columns are returned as PHP arrays. JSON columns are returned
        as text, so use json_decode() to read them.</li>
</ul>

<h3>Controlling Cost</h3>
<ul>
    <li>Name the columns you need instead of selecting all of them. BigQuery charges for the columns it reads.</li>
    <li>Do not rely on LIMIT to lower the cost. For most tables, BigQuery reads the same amount of data with or without it.</li>
    <li>Save the results of a frequent report, for example in <a href="/docs/redis">Redis</a>, instead of running it each
        time a page loads.</li>
</ul>
<br>
<p>
    For current prices and the free monthly amount, see
    <a href="https://cloud.google.com/bigquery/pricing" target="_blank" rel="noopener">BigQuery pricing</a>.
</p>

<h3>Handling Errors</h3>
<p>
    If a statement fails, the method returns false and the reason goes to the PHP error log, which you can read with
    <strong>docker compose logs php</strong>. An empty list means that no record matched, so compare the result with
    === false:
</p>
<pre><code class="language-php">$pages = $pageViewModel->select('page_views');

if ($pages === false) {
    echo "The report is not available.";
}
</code></pre>
<br>
<p>
    If the settings are incomplete or the key file cannot be read, creating the Model throws a DatabaseConnectionException,
    and the visitor sees an error page. Catch the exception if your page can work without BigQuery:
</p>
<pre><code class="language-php">try {
    $pageViewModel = $this->model('PageView');
} catch (DatabaseConnectionException $e) {
    // Continue without the report.
}
</code></pre>
<br>
<p>
    Text is returned exactly as it is stored. Escape it with htmlspecialchars() when you display it in a View.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
