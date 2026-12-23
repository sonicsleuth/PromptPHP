<?php
if (!defined('BASE_PATH')) exit('No direct script access allowed');

/*
 * AI GUIDANCE
 * - Do not add real endpoints to this file. Copy it within /app/controllers/api/, and rename the file and the class.
 * - Begin every public method with $this->authenticateToken($this->validAuthTokens). A method without it is open to
 *   anyone.
 * - jsonResponse() sends the response and ends the script, so no code after it runs.
 * - Check every value in $data before you use it, and pass it to the database as a bound parameter.
 * - Give each API its own token: an environment variable, read in /app/config/api.php.
 * - The documentation page /app/views/docs/api.php lists the code below. Change both together, without this comment.
 * - See /app/controllers/README.md for the rules shared by every Controller.
 */

/*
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