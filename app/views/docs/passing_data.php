<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Passing Data</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Passing Data from a Controller to a View</h2>
<p>
    This page is a working example. Its Controller gets a list of users from a Model, adds another value, and passes
    both to this View.
</p>
<p>The code is in these files:</p>
<ul>
    <li><strong>/app/models/User.php</strong> - the getUsers() method</li>
    <li><strong>/app/controllers/Examples.php</strong> - the passing_data() method</li>
    <li><strong>/app/views/docs/passing_data.php</strong> - this page</li>
</ul>
<br>
<p>
    <strong>Note:</strong> The users shown on this page come from the sample database tables. If no users appear in the
    output below, create the tables first. See <a href="http://localhost/setup">Setting Up the Database</a>.
</p>

<h3>Step 1: Pass the Data from the Controller</h3>
<p>
    In the Controller, put the values in an associative array and pass it to the view() method as the second argument:
</p>
<pre><code class="language-php">public function passing_data(): void
{
    $user = $this->model('User');

    $users = $user->getUsers();

    $data = [
        'is_admin' => 'yes', // Some arbitrary value we may need in the View.
        'users' => $users    // Zero or more user records from the database.
    ];

    $this->view('docs/passing_data', $data);
}
</code></pre>

<h3>Step 2: Use the Data in the View</h3>
<p>
    In the View, you can access the values in either of two ways: through the $data array, or through a variable that is
    automatically created for each key in the array.
</p>
<p>
    <strong>Option 1: Use the $data array.</strong> The values are in $data['users'] and $data['is_admin']. This example
    displays the whole array:
</p>
<pre><code class="language-php">print_r($data);</code></pre>
<p>Output:</p>
<pre><code class="language-text">
<?php
print_r($data);
?>
</code></pre>
<br>
<p>
    <strong>Option 2: Use the automatically created variables.</strong> Each key in the $data array becomes a variable
    with the same name, so you can write $users instead of $data['users']. This example loops through the users:
</p>
<pre><code class="language-php">if (!empty($users)) {
    foreach ($users as $user) {
        echo "Id: " . $user['id'] . PHP_EOL;
        echo "Username: " . $user['username'] . PHP_EOL;
        echo "Role: " . $user['role'] . PHP_EOL;
        echo "--------------" . PHP_EOL;
    }
}
</code></pre>
<p>Output:</p>
<pre><code class="language-text">
<?php
if(!empty($users)) {
    foreach($users as $user) {
        echo "Id: " . $user['id'] . PHP_EOL;
        echo "Username: " . $user['username'] . PHP_EOL;
        echo "Role: " . $user['role'] . PHP_EOL;
        echo "--------------" . PHP_EOL;
    }
}
?>
</code></pre>
<p>
    <strong>Important:</strong> The getUsers() method leaves out the password column on purpose. Never pass passwords to
    a View, even when they are hashed.
</p>
<p>A single value works the same way:</p>
<pre><code class="language-php">echo "Are you an admin? " . $is_admin;</code></pre>
<p>Output:</p>
<pre><code class="language-text">
<?php
echo "Are you an admin? " . $is_admin;
?>
</code></pre>
<br>
<p>
    <strong>Tip:</strong> When you display data that came from a user in an HTML page, escape it first with PHP's
    htmlspecialchars() function. This prevents the data from running as code in the browser.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>