<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Creating API Interfaces</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Creating API Interfaces</h2>
<p>
    Any Controller method can return JSON. However, a dedicated API Controller is a better choice, because it can protect
    its endpoints with an API token and check that each request uses the correct HTTP method.
</p>
<p>
    PromptPHP includes a template to start from: <strong>/app/controllers/api/ApiTemplate.php</strong>. It handles the
    requests and responses. You add the database code that creates, reads, updates, and deletes your records, in the
    places marked “TODO”.
</p>

<h3>Creating Your Own API</h3>
<ul>
    <li>Copy ApiTemplate.php to a new file in <strong>/app/controllers/api/</strong>, such as
        <strong>SalesReport.php</strong>.</li>
    <li>Rename the class to match the file name, such as <strong>SalesReport</strong>.</li>
    <li>Replace each “TODO” comment with your own code.</li>
    <li>Call your API at <strong>/api/sales-report/</strong> followed by the method name.</li>
</ul>

<h3>Endpoints</h3>
<p>The template provides these endpoints:</p>
<ul>
    <li><strong>Create:</strong> POST http://localhost/api/ApiTemplate/create<br>
        Send the data as “multipart/form-data”.</li>
    <li><strong>Read:</strong> GET http://localhost/api/ApiTemplate/read<br>
        To read one record, add its ID to the end of the URL, such as /read/123.</li>
    <li><strong>Update:</strong> PUT http://localhost/api/ApiTemplate/update/123<br>
        Send the data as “application/x-www-form-urlencoded”.</li>
    <li><strong>Delete:</strong> DELETE http://localhost/api/ApiTemplate/delete/123</li>
</ul>
<br>
<p>
    Every response is JSON with a “status” and a “message”. When there is data to return, it is in “data”.
    If the API token is missing or invalid, the response status is 401. If a request uses the wrong HTTP method, the
    response status is 405.
</p>

<h3>Protecting Endpoints with a Token</h3>
<p>
    Clients send their API token in a request header named <strong>Api-Token</strong>. The template compares it with the
    tokens listed in $validAuthTokens.
</p>
<ul>
    <li>The template's token is <strong>API_TOKEN_TEMPLATE</strong>. Set its value in the <strong>.env</strong> file in the project
        root, and then run <strong>docker compose up -d</strong>. If you do not have this file, copy
        <strong>.env-example</strong> and name the copy .env. PHP reads the value in
        <strong>/app/config/api.php</strong>. Until you set a token, the template rejects every request.</li>
    <li>Never write a real token in your PHP files. Store it as a secret environment value.</li>
    <li>Every endpoint in the template requires a token. When you add a new method, protect it by adding the
        following line at the start:</li>
</ul>
<pre><code class="language-php">$this->authenticateToken($this->validAuthTokens);</code></pre>

<h3>The API Template</h3>
<pre><code class="language-php">/*
 * API Template
 * Path: /app/controllers/api/ApiTemplate.php
 *
 * A template PHP class that processes API requests using CRUD operations (Create, Read, Update, Delete)
 * and token-based authentication.
 *
 * Calling the API endpoints:
 * CREATE  http://localhost/api/ApiTemplate/create (POST) Pass form data as "form-data"
 * READ    http://localhost/api/ApiTemplate/read (GET)
 * UPDATE  http://localhost/api/ApiTemplate/update/123 (PUT) Pass form data as "x-www-form-urlencoded"
 * DELETE  http://localhost/api/ApiTemplate/delete/123 (DELETE)
 *
 * Use header AUTH-TYPE:"API Key" with a Key:"Api-Token" and Value:"your_api_key" for all request types.
 */

class ApiTemplate extends Controller
{
    private $myModel;
    private $authToken;

    // The name of the header token key to find when receiving a request.
    private $authTokenKeyName = 'Api-Token';

    // DO NOT STORE REAL TOKENS HERE... as I have done here for this template example.
    // Insert them as secret environment values. eg: from a ".env" file.
    // We can store more than one in this array as you might want to have a token for each protocol.
    private $validAuthTokens = [API_TOKEN_TEMPLATE];

    public function __construct()
    {
        // Get the authorization token from headers
        $this->authToken = $this->getApiToken($this->getAllHeaders());

        // Database Models used in this API
        // $this->myModel = $this->model('MyModel');
    }

    // Function to authenticate a token
    private function authenticateToken(array $validTokens = []): void
    {
        // Accept only a token that is an exact match. hash_equals() takes the same time for every wrong token,
        // so that the response time does not help anyone guess it.
        foreach ($validTokens as $validToken) {
            if (!empty($validToken) && !empty($this->authToken) && hash_equals($validToken, $this->authToken)) {
                return;
            }
        }

        $this->jsonResponse(401, "Missing or invalid API token");
    }

    // Private function to extract the API token from the request header
    private function getApiToken($headers): ?string
    {
        if (isset($headers[$this->authTokenKeyName])) {
            return $headers[$this->authTokenKeyName];
        }
        return null;
    }

    private function getAllHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                // Convert HTTP_HEADER_NAME to Header-Name
                $header = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$header] = $value;
            }
        }
        return $headers;
    }

    // Function to handle Create (POST) request with form data
    public function create(): void
    {
        // Validate AuthToken
        $this->authenticateToken($this->validAuthTokens);

        // Check if the request method is POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(405, "Invalid request method. Use POST.");
        }

        // Retrieve form data from POST request
        // Make sure the data sent by the form is using: "form-data" to ensure we get a key:value array as $data.
        $data = $_POST;

        if (empty($data)) {
            $this->jsonResponse(400, "No form data provided.");
        }

        // TODO: Add Logic to handle the creation of resources here
        // Example: Insert data into the database

        // Return success or failure message (add your conditional blocks here)
        $this->jsonResponse(201, "Resource created successfully", $data);
    }

    // Function to handle Read (GET) request
    public function read($id = null): void
    {
        // Validate AuthToken
        $this->authenticateToken($this->validAuthTokens);

        // Check if the request method is GET
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse(405, "Invalid request method. Use GET.");
        }

        // TODO: Add Logic to handle reading resources here
        // Example: Fetch data from the database by ID

        // Return success or failure message (add your conditional blocks here)
        if ($id) {
            $this->jsonResponse(200, "Resource retrieved successfully", "Resource with ID: $id");
        } else {
            $this->jsonResponse(200, "All resources retrieved successfully", "All resources");
        }
    }

    // Function to handle Update (PUT) request
    public function update($id): void
    {
        // Validate AuthToken
        $this->authenticateToken($this->validAuthTokens);

        // Check if the request method is PUT
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(405, "Invalid request method. Use PUT.");
        }

        // Retrieve data from PUT request
        // Make sure the data sent by the form is using: "x-www-form-urlencoded" to ensure we get a key:value array as $data.
        parse_str(file_get_contents("php://input"), $data);

        if (empty($data)) {
            $this->jsonResponse(400, "No data provided.");
        }

        // TODO: Add Logic to handle updating resources here
        // Example: Update resource in the database by ID

        // Return success or failure message (add your conditional blocks here)
        $this->jsonResponse(200, "Resource with ID: $id updated successfully", $data);
    }

    // Function to handle Delete (DELETE) request
    public function delete($id): void
    {
        // Validate AuthToken
        $this->authenticateToken($this->validAuthTokens);

        // Check if the request method is DELETE
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->jsonResponse(405, "Invalid request method. Use DELETE.");
        }

        // TODO: Logic to handle deleting resources here
        // Example: Remove resource from the database by ID

        // Return success or failure message (add your conditional blocks here)
        $this->jsonResponse(200, "Resource with ID: $id deleted successfully");
    }

    // Private function to send JSON response with appropriate headers
    private function jsonResponse($statusCode, $message, $data = null): never
    {
        // Set the HTTP response status code
        http_response_code($statusCode);

        // Set content type to application/json
        header('Content-Type: application/json');

        // Prepare the response array
        $response = [
            'status' => $statusCode,
            'message' => $message,
        ];

        // If there's data, include it in the response
        if ($data !== null) {
            $response['data'] = $data;
        }

        // Return the response as JSON
        echo json_encode($response);
        exit; // Stop further script execution
    }
}
</code></pre>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
