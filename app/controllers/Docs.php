<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * DOCS CONTROLLER
 * Serves the documentation pages at /docs. Each public method is one page, and its View is in /app/views/docs/.
 *
 * AI GUIDANCE
 * - The methods are also working examples of sessions, Redis, RabbitMQ, AWS S3, and the Geocoder.
 * - Some of them take real actions: redis() and rabbitmq() write sample data, geocoder() calls the US Census service,
 *   and aws_s3_example() writes to the configured S3 bucket and to /public/img/.
 * - To add a page, add a public method here and a View in /app/views/docs/, and add the page to
 *   /app/views/docs/README.md.
 * - See /app/controllers/README.md for the rules shared by every Controller.
 */
class Docs extends Controller
{
    public function __construct()
    {
        $this->load_helper(['view']);
    }

    public function index(string $param1 = '', string $param2 = ''): void
    {
        $logsModel = $this->model('Log');

        // Start the session, because the page displays the visitor's own $_SESSION.
        $this->model('Session');

        $data = [
            "logs" => $logsModel->getLogs(),
        ];

        $this->view('docs/index', $data);
    }

    public function session(): void
    {
        $this->model('Session');

        $_SESSION['fname'] = 'Walter';
        $_SESSION['lname'] = 'Smith';
        $_SESSION['title'] = 'Sales Manager';

        echo "<pre>";
        echo "GET ALL SESSION DATA:" . PHP_EOL;
        print_r($_SESSION);

    }

    public function language(): void
    {
        $this->view('docs/language');
    }

    public function redis(): void
    {
        try {
            $redis = new RedisModel(); // Directly accessible when installed as a core service here: app/init.php
        } catch (RuntimeException $e) {
            // Show the page without the live values.
            $this->view('docs/redis', ['name' => $e->getMessage(), 'date' => $e->getMessage(), 'user' => $e->getMessage()]);
            return;
        }

        // Store some simple values:
        $redis->set('name', 'John Doe');
        $redis->set('date', date("Y-m-d H:i:s"));

        $name = $redis->get('name');
        $date = $redis->get('date');

        // Store a JSON object:
        // Create a sample JSON object (as an associative array in PHP)
        $data = [
            "name" => "John Doe",
            "email" => "john.doe@example.com",
            "age" => 30,
            "location" => "New York"
        ];

        $jsonData = json_encode($data);

        $redis->set('user:1001', $jsonData); // Store the JSON object in Redis under the key 'user:1001'

        $storedJsonData = $redis->get('user:1001');

        $user = json_decode($storedJsonData, true);

        $data = [
            'name' => $name,
            'date' => $date,
            'user' => $user
        ];

        $this->view('docs/redis', $data);
    }

    public function aws_s3(): void
    {
        $this->view('docs/aws_s3');
    }

    public function aws_s3_example(): void
    {
        $s3Manager = new AWS_S3_Model();

        echo "<pre>" . PHP_EOL;

        // Upload File
        // We are uploading the PromptPHP logo from the Public image directory.
        // If the upload fails, the Model writes the reason to the PHP error log, and there is nothing more to show.
        if ($s3Manager->uploadFile('PromptPHP.png', '../public/img/PromptPHP.png') === false) {
            echo "The upload failed. See the PHP error log for the reason: docker compose logs php" . PHP_EOL;
            return;
        }
        echo "File uploaded from: /public/img/PromptPHP.png" . PHP_EOL . PHP_EOL;

        // List Files
        $files = $s3Manager->listFiles();
        echo "List of Files:" . PHP_EOL;
        print_r($files);
        echo PHP_EOL;

        // Get Timestamp of file
        $timestamp = $s3Manager->getFileTimestamp('PromptPHP.png');
        echo "Timestamp of PromptPHP.png:" . PHP_EOL;
        echo $timestamp . PHP_EOL . PHP_EOL;

        // Get Size of file
        $filesize = $s3Manager->getFileSize('PromptPHP.png');
        echo "Size of PromptPHP.png in bytes:" . PHP_EOL;
        echo $filesize . PHP_EOL . PHP_EOL;

        // Download File
        if ($s3Manager->downloadFile('PromptPHP.png', '../public/img/PromptPHP-copy.png') !== false) {
            echo "File downloaded to: /public/img/PromptPHP-copy.png" . PHP_EOL;
        }
    }

    public function gcp_bigquery(): void
    {
        $this->view('docs/gcp_bigquery');
    }

    public function api(): void
    {
        $this->view('docs/api');
    }

    public function geocoder(): void
    {
        $Geocoder = new Geocoder(); // Directly accessible when installed as a core service here: app/init.php

        /*
         * GET MULTIPLE ADDRESSES
         */

        $multiple_address_input = array(
            array(
                'id' => '111',
                'street' => '1600 Amphitheatre Parkway',
                'city' => 'Mountain View',
                'state' => 'CA',
                'zip' => '94043',
            ),
            array(
                'id' => '222',
                'street' => '1600 Pennsylvania Avenue',
                'city' => 'Washington',
                'state' => 'DC',
                'zip' => '20500',
            ),
            // Add more addresses as needed
        );

        $multiple_address_output = $Geocoder->geocodeMultipleAddresses('temp_csv_filename', $multiple_address_input, 'destination.csv');

        /*
         * GET SINGLE ADDRESS
         */

        $single_address_input = "4600 Silver Hill Rd, Washington, DC 20233";

        $single_address_output = $Geocoder->geocodeSingleAddress($single_address_input);

        $data = [
            'multiple_address_input' => $multiple_address_input,
            'multiple_address_output' => $multiple_address_output,
            'single_address_input' => $single_address_input,
            'single_address_output' => $single_address_output,
            ];

        $this->view('docs/geocoder', $data);
    }

    public function rabbitmq(): void
    {
        // A status message displayed on document page.
        $status_messages= '';

        // PRODUCE - Send Message to RabbitMQ
        try {
            // Open Connection
            $rabbit = new RabbitMQ(RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_DEFAULT_USER, RABBITMQ_DEFAULT_PASS);

            // Create the queue first, so that the message has somewhere to go.
            $rabbit->createQueue('user_queue', ['user.created']);

            // Publish a message with the routing key 'user.created'
            $rmq_message = json_encode(['user_id' => 123, 'name' => 'John Doe']);
            $rabbit->publish('user.created', $rmq_message);

            // Close the connection
            $rabbit->close();

            // Append status to the documentation message output.
            $status_messages .= "Produced: " . $rmq_message . PHP_EOL;

        } catch (Exception $e) {
            // Handle exception
            echo 'Error: ' . $e->getMessage();
        }

        // Set delay between Producing and Consuming. Give RabbitMQ time to prepare the queue.
        sleep(5);

        // Consume - Get Messages from RabbitMQ
        try {
            // Open Connection
            $rabbit = new RabbitMQ(RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_DEFAULT_USER, RABBITMQ_DEFAULT_PASS);

            // This callback function will process your messages, if any are received.
            $callback = function ($msg) use (&$status_messages) {

                // TODO: You can process the message here
                // $msg->body, for this example, returns a json object with user info.

                // Acknowledge the message
                $msg->ack();

                // Append status to the documentation message output.
                $status_messages .= 'Consumed: ' . $msg->body . PHP_EOL;
                $status_messages .= "Delivery tag: " . $msg->delivery_info['delivery_tag'] . PHP_EOL;
            };

            // Consume messages from the 'user_queue' associated to the 'user.created' routing-key
           $rabbit->consume('user_queue', ['user.created'], $callback, $status_messages);

            // Close the connection
            $rabbit->close();

        } catch (Exception $e) {
            // Handle exception
            echo 'Error: ' . $e->getMessage();
        }

        // Prepare the View (web page)
        $data = [
            'status_messages' => $status_messages
        ];

        $this->view('docs/rabbitmq', $data);
    }

}