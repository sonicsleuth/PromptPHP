<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Using Redis</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Using Redis</h2>
<p>
    Redis is an in-memory data store that keeps values under named keys. Because the data is in memory, it is very fast to
    read and write. To learn more, see <a href="https://redis.io">https://redis.io</a>.
</p>
<p>You can use Redis as:</p>
<ul>
    <li>A cache for the results of frequent database queries.</li>
    <li>A place to store session data.</li>
    <li>A data store, if you configure it to save its data permanently.</li>
</ul>
<br>
<p>
    PromptPHP includes a Redis Model, <strong>RedisModel</strong>, located at
    <strong>/app/core/plugins/Redis.php</strong>. It is loaded in <strong>/app/init.php</strong>, so you can use it in any
    Controller. The included Docker setup also starts a Redis server.
</p>

<h3>Storing and Reading Values</h3>
<pre><code class="language-php">// Create an instance of the Redis Model.
$redis = new RedisModel();

// Store a value. If the key already exists, its value is replaced.
$redis->set('name', 'John Doe');

// Read a value. If the key does not exist, get() returns false.
$name = $redis->get('name');
echo $name; // Output: John Doe

// Check whether a key exists.
if ($redis->exists('name')) {
    echo 'Key exists!';
}

// Delete a key.
$redis->delete('name');
</code></pre>
<br>
<p>
    <strong>Example:</strong> The following values were stored in Redis and read back while this page was loading. The code
    is in the redis() method of <strong>/app/controllers/Docs.php</strong>.
</p>
<pre><code class="language-text">
<?php
echo "Value for NAME = ". $data['name'] . PHP_EOL;
echo "Value for DATE = ". $data['date'] . PHP_EOL;
?>
</code></pre>
<p>
    <strong>Note:</strong> The date changes each time you reload this page, because the page stores a new value for “date”
    in Redis.
</p>

<h3>Handling Errors</h3>
<p>
    If the Model cannot connect to Redis, creating it throws a RuntimeException, and the reason goes to the PHP error log.
    Catch the exception if your page can work without the cache:
</p>
<pre><code class="language-php">try {
    $redis = new RedisModel();
} catch (RuntimeException $e) {
    // Continue without the cache.
}
</code></pre>

<h3>Storing Arrays as JSON</h3>
<p>
    Redis stores each value as a string. To store an array, convert it to JSON first, and convert it back when you read it:
</p>
<pre><code class="language-php">$redis = new RedisModel();

// Create an array of user data.
$data = [
    "name" => "John Doe",
    "email" => "john.doe@example.com",
    "age" => 30,
    "location" => "New York"
];

// Convert the array to a JSON string, and store it under the key 'user:1001'.
$redis->set('user:1001', json_encode($data));

// Read the JSON string, and convert it back to an array.
$user = json_decode($redis->get('user:1001'), true);

print_r($user);
</code></pre>
<br>
<p>
    <strong>Example:</strong> The following user was stored in Redis and read back while this page was loading:
</p>
<pre><code class="language-text">
<?php
print_r($data['user'])
?>
</code></pre>

<h3>Keeping Data After a Restart</h3>
<p>
    Redis works in memory, so do not use it as the only copy of important data unless you configure it to save that data.
    With the included Docker setup, Redis saves occasional snapshots, but recent changes can be lost if it stops
    unexpectedly. Running <strong>docker compose down</strong> removes the container, and the next one starts empty.
</p>
<p>Redis offers two ways to save its data to disk:</p>
<ul>
    <li><strong>RDB (Redis Database):</strong> saves a snapshot of the data at intervals.</li>
    <li><strong>AOF (Append-Only File):</strong> records every change as it happens.</li>
</ul>
<br>
<p>
    To learn how to configure them, search for “persistence” at <a href="https://redis.io">https://redis.io</a>.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
