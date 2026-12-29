<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Welcome</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<h3>Welcome</h3>
<p>If you can see this page, <strong>PromptPHP is working.</strong></p>
<p>
    PromptPHP is a ready-to-use PHP framework with a <strong>Docker container</strong> that builds a
    <strong>LAMP stack for PHP 8.5.12</strong>.
</p>

<h3>Why Build with PHP and AI?</h3>
<p>
    PHP runs about two-thirds of all websites whose programming language is known, according to
    <a href="https://w3techs.com/technologies/details/pl-php" target="_blank" rel="noopener">W3Techs</a>. After three
    decades of use, there is a vast amount of public PHP code, documentation, and discussion for AI models to learn from.
</p>
<p>
    That matters when you build with an AI agent. Research has found that AI models tend to
    <a href="https://arxiv.org/abs/2208.08227" target="_blank" rel="noopener">write better code in widely used
    languages</a> than in less common ones. Choosing a language that AI already knows well is a good practice, and it is the
    reason PromptPHP is built on PHP.
</p>
<p>
    PromptPHP adds the other half: a simple, predictable structure and clear documentation written for AI agents as well as
    people. An agent brings its knowledge of PHP, and PromptPHP shows it how your application is organized.
</p>
<p>
    To learn how to use PromptPHP, read the <a href="/docs">documentation</a>, or go straight to a topic below.
</p>

<h3>Getting Started</h3>
<ul>
    <li><a href="/docs#requirements">Requirements</a></li>
    <li><a href="/docs#start">Getting Started</a></li>
    <li><a href="/docs#setup">Setting Up the Database</a></li>
    <li><a href="/docs#features">Features</a></li>
</ul>

<h3>Building Your Application</h3>
<ul>
    <li><a href="/docs#routing">URL Routing</a></li>
    <li><a href="/docs#models">Models</a></li>
    <li><a href="/docs#views">Views</a></li>
    <li><a href="/docs#controllers">Controllers</a></li>
    <li><a href="/examples/passing_data">Passing Data from a Controller to a View</a></li>
    <li><a href="/docs#sessions">Sessions</a></li>
    <li><a href="/docs#logs">Message Logs</a></li>
    <li><a href="/docs/language">Language Dictionaries</a></li>
    <li><a href="/docs/api">API Interfaces</a></li>
</ul>

<h3>Using the Included Services</h3>
<ul>
    <li><a href="/docs/redis">Redis, the In-Memory Cache</a></li>
    <li><a href="/docs/rabbitmq">RabbitMQ, the Message Broker</a></li>
    <li><a href="/docs/aws_s3">AWS S3 Object Storage Service</a></li>
    <li><a href="/docs/gcp_bigquery">Google Cloud BigQuery, the Data Warehouse</a></li>
    <li><a href="/docs/geocoder">US Census Geocoder</a></li>
</ul>

<h3>PHP Information</h3>
<p>
    See your <a href="/home/phpinfo">PHP configuration and installed extensions</a>. That page also shows your environment
    values, including passwords and keys, so it works only when ENVIRONMENT is set to “development” in
    <strong>/public/index.php</strong>. Before you deploy your application, set ENVIRONMENT to “production”.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>