<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Using RabbitMQ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Using RabbitMQ</h2>
<p>
    RabbitMQ is a message broker: one part of your application sends a message, and another part receives and processes it
    later. To learn more, see <a href="https://www.rabbitmq.com">https://www.rabbitmq.com</a>.
</p>
<p>
    PromptPHP includes a RabbitMQ Model, located at <strong>/app/core/plugins/RabbitMQ.php</strong>. It is loaded in
    <strong>/app/init.php</strong>, so you can use it in any Controller. The included Docker setup also starts a RabbitMQ
    server.
</p>
<p>
    The Model uses the php-amqplib library, which is already listed in <strong>composer.json</strong>. If the library is
    missing from your <strong>vendor</strong> directory, install it by running this command in the project root:
</p>
<pre><code class="language-text">docker compose exec php composer install</code></pre>

<h3>RabbitMQ Management Console</h3>
<p>
    While RabbitMQ is running, you can open its Management Console at
    <a href="http://localhost:15672" target="_blank" rel="noopener">http://localhost:15672</a>. Log in with:
</p>
<ul>
    <li>Username: <strong><?php echo RABBITMQ_DEFAULT_USER; ?></strong></li>
    <li>Password: <strong><?php echo RABBITMQ_DEFAULT_PASS; ?></strong></li>
</ul>

<h3>Live Example</h3>
<p>
    This page sends a message to RabbitMQ and then receives one each time it loads. The code is in the rabbitmq() method of
    <strong>/app/controllers/Docs.php</strong>. It waits 5 seconds between the two steps, so the page is slow to load.
</p>
<p>This is the result:</p>
<pre><code class="language-text"><?php print_r($status_messages); ?></code></pre>
<br>
<p>
    The two messages are usually the same, but the page could also receive an earlier message that was still waiting in the
    queue.
</p>

<h3>How It Works</h3>
<ul>
    <li><strong>Producer:</strong> the publish() method sends a message with a routing key, such as “user.created”.</li>
    <li><strong>Exchange:</strong> RabbitMQ receives the message in an exchange, which delivers it to every queue whose
        routing pattern matches the routing key. This Model uses a topic exchange, so a pattern can contain a wildcard.
        For example, “user.*” matches both “user.created” and “user.updated”.</li>
    <li><strong>Queue:</strong> the queue holds each message until a consumer receives it.</li>
    <li><strong>Consumer:</strong> the consume() method receives one message from a queue and passes it to your callback
        function.</li>
</ul>

<h3>Sending a Message (Producer)</h3>
<ul>
    <li>Open a connection to RabbitMQ.</li>
    <li>Create the queue that will hold the message.</li>
    <li>Publish your message with a routing key.</li>
    <li>Close the connection.</li>
</ul>
<pre><code class="language-php">$rabbit = new RabbitMQ(RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_DEFAULT_USER, RABBITMQ_DEFAULT_PASS);

// Create the queue, and send it every message that matches 'user.*'.
$rabbit->createQueue('user_queue', ['user.*']);

// Publish a message with the routing key 'user.created'.
$rabbit->publish('user.created', json_encode(['user_id' => 123, 'name' => 'John Doe']));

// Close the connection.
$rabbit->close();
</code></pre>
<br>
<p>
    <strong>Important:</strong> A message published before its queue exists is lost, so always call createQueue() first. If the
    queue already exists, createQueue() leaves it and its messages unchanged.
</p>

<h3>Receiving a Message (Consumer)</h3>
<ul>
    <li>Open a connection to RabbitMQ.</li>
    <li>Check a queue for a message that matches your routing keys.</li>
    <li>If there is a message, process it in the callback function and acknowledge it.</li>
    <li>Close the connection.</li>
</ul>
<pre><code class="language-php">$rabbit = new RabbitMQ(RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_DEFAULT_USER, RABBITMQ_DEFAULT_PASS);

// Define the callback that processes the message.
$callback = function ($msg) {
    echo 'Received: ' . $msg->body . PHP_EOL;

    // Acknowledge the message so that RabbitMQ removes it from the queue.
    $msg->ack();
};

// Optional: consume() adds a note to this variable if no message arrives or an error occurs.
$status_messages = '';

// Receive one message from 'user_queue', which gets every message that matches 'user.*'.
$rabbit->consume('user_queue', ['user.*'], $callback, $status_messages);

// Close the connection.
$rabbit->close();
</code></pre>
<br>
<p>Keep these points in mind:</p>
<ul>
    <li>Each call to consume() receives one message, oldest first. If no message arrives within 5 seconds, it stops
        waiting.</li>
    <li>If your callback does not acknowledge a message, RabbitMQ puts it back in the queue and delivers it again.</li>
    <li>The queue is durable and its messages are saved to disk, so waiting messages are kept when RabbitMQ
        restarts. Running <strong>docker compose down</strong> removes the container and its messages.</li>
</ul>

<h3>Troubleshooting</h3>
<p>
    If the connection fails, check that the RabbitMQ container is running and that its ports, 5672 and 15672, are
    available. If RabbitMQ takes unusually long to respond, check its logs:
</p>
<pre><code class="language-text">docker logs prompt-rabbitmq-container</code></pre>
<br>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
