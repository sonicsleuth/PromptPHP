<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Setting Up the Database</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<?php
if(!empty($data) && $data['status']) {
    echo "<div style='background: yellow; font-size: 2em; padding: 10px; margin-bottom: 25px;'>MySQL database setup: ".$data['status']."</div>";
}
?>

<p><a href="/docs">Go Back</a></p>

<h2>Setting Up the Database</h2>
<p>
    This page creates the MySQL tables used by the documentation and fills them with sample data.
</p>

<h3>Step 1: Check Your Database Settings</h3>
<p>
    These are the database settings that PHP received when you started the Docker container. They come from the
    “environment” section of the “php” service in <strong>docker-compose.yml</strong>, which is in the project root.
</p>
<pre><code class="language-text">
<?php
echo "DB_HOST: " . $_ENV['DB_HOST'] . PHP_EOL;
echo "DB_DATABASE: " . $_ENV['DB_DATABASE'] . PHP_EOL;
echo "DB_USERNAME: " . $_ENV['DB_USERNAME'] . PHP_EOL;
echo "DB_PASSWORD: " . $_ENV['DB_PASSWORD'] . PHP_EOL;
?>
</code></pre>
<p>
    If the panel above shows a value for each setting and no PHP errors, you can continue.
</p>
<p>
    <strong>Important:</strong> This page displays your database password, and anyone who can open it can reset the
    tables. It works only when ENVIRONMENT is set to “development” in <strong>/public/index.php</strong>. Before you
    deploy your application, set ENVIRONMENT to “production”.
</p>

<h3>Step 2: Run the Database Setup</h3>
<p>
    <strong>Warning:</strong> The setup deletes the <strong>users</strong>, <strong>logs</strong>, and
    <strong>sessions</strong> tables if they already exist, and then creates them again. Any data in those tables is lost.
</p>
<p>
    To create the tables and add the sample data, click this link:
    <a href="http://localhost/setup/migrateUp"><strong>Run Database Setup</strong></a>
</p>
<p>
    When the page reloads, a message at the top shows whether the setup succeeded or failed. To see the sample log
    records it added, open the <a href="/docs#logs">Message Logs section</a>.
</p>

<h3>What the Setup Does</h3>
<p>
    After deleting any existing copies of the tables, the setup runs the following SQL statements. The code is in
    <strong>/app/controllers/Setup.php</strong> and <strong>/app/models/Migration.php</strong>.
</p>

<p><strong>Create the users table and add sample users:</strong></p>
<pre><code class="language-text">CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL
);

INSERT INTO users (username, password, role)
VALUES
('john_doe', '&lt;hash of password123>', 'admin'),
('jane_smith', '&lt;hash of pass456>', 'user'),
('bob_jones', '&lt;hash of qwerty789>', 'user');
</code></pre>
<p>
    <strong>Note:</strong> The setup stores each sample password as a hash, created with PHP's password_hash() function.
    Do the same in a real application, and check a password with password_verify().
</p>

<p><strong>Create the logs table and add sample log records:</strong></p>
<pre><code class="language-text">CREATE TABLE IF NOT EXISTS logs (
    event_type     varchar(45) NULL,
    event_message  text NULL,
    event_script   varchar(255) NULL,
    event_datetime datetime DEFAULT CURRENT_TIMESTAMP NULL
);

INSERT INTO logs (event_type, event_script, event_message)
VALUES
('error', 'MyController.php', 'MyController::get - Failed to get records.'),
('success', 'MyController.php', 'MyController::set - Successful operation.'),
('warning', 'MyController.php', 'MyController::update - Process took 2000ms.');
</code></pre>
<br>
<p><strong>Create the sessions table:</strong></p>
<pre><code class="language-text">CREATE TABLE IF NOT EXISTS sessions (
    session_id CHAR(32) NOT NULL,
    session_data MEDIUMTEXT NOT NULL,
    session_lastaccesstime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (session_id)
);
</code></pre>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>