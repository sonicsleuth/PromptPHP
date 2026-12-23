<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
 * AWS S3 Model is a Model for working with objects stored in an AWS S3 bucket.
 *
 * First, make sure to install the AWS SDK via Composer if you haven’t done so:
 * composer require aws/aws-sdk-php
 *
 * AI GUIDANCE
 * - Create it with "new AWS_S3_Model()". Do not use $this->model(), because it is not in /app/models/.
 * - The settings come from environment variables, read in /app/config/aws.php. Never write a key in a PHP file.
 * - On an error, such as a refused key or a missing local file, each method returns false and writes the message to the
 *   PHP error log. Compare the result with === false.
 * - uploadFile() and updateFile() are the same, and both replace an existing file without a warning.
 * - listFiles() returns at most 1,000 files.
 * - Do not take $key or a file path directly from a request.
 * - See /app/core/README.md for the other plugins, and /docs/aws_s3 for the documentation page.
 *
 * EXAMPLES OF USAGE:
 *
 * These values should NEVER be stored in your public scripts.
 * Use a .env file or a service like Parameter Store on AWS to make them available to this app.
 *
 * $bucketName = 'your-bucket-name';
 * $region = 'your-region';
 * $version = 'latest';
 * $accessKey = 'your-access-key';
 * $secretKey = 'your-secret-key';
 *
 * $s3Manager = new AWS_S3_Model($bucketName, $region, $version, $accessKey, $secretKey);
 * // Or use the settings in /app/config/aws.php: $s3Manager = new AWS_S3_Model();
 *
 * // Upload a file
 * $s3Manager->uploadFile('test-file.txt', '/path/to/local/file.txt');
 *
 * // Download a file
 * $s3Manager->downloadFile('test-file.txt', '/path/to/save/file.txt');
 *
 * // Update a file
 * $s3Manager->updateFile('test-file.txt', '/path/to/new/file.txt');
 *
 * // Delete a file
 * $s3Manager->deleteFile('test-file.txt');
 *
 * // List files
 * $files = $s3Manager->listFiles();
 * print_r($files);
 *
 * // Get file timestamp
 * $timestamp = $s3Manager->getFileTimestamp('test-file.txt');
 * echo $timestamp;
 *
 */

use Aws\S3\S3Client;

class AWS_S3_Model
{
    private $s3Client;
    private $bucketName;

    public function __construct($bucketName = AWS_BUCKET_NAME, $region = AWS_REGION, $version = AWS_VERSION, $accessKey = AWS_ACCESS_KEY, $secretKey = AWS_SECRET_KEY)
    {
        $this->bucketName = $bucketName;
        $this->s3Client = new S3Client([
            'region'  => $region,
            'version' => $version,
            'credentials' => [
                'key'    => $accessKey,
                'secret' => $secretKey,
            ],
        ]);
    }

    // CREATE: Upload a file to S3
    public function uploadFile($key, $filePath): mixed
    {
        try {
            $result = $this->s3Client->putObject([
                'Bucket' => $this->bucketName,
                'Key'    => $key,
                'SourceFile' => $filePath,
            ]);
            return $result['ObjectURL'];
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error uploading file: ' . $e->getMessage());
            return false;
        }
    }

    // READ: Download a file from S3
    public function downloadFile($key, $saveAs): mixed
    {
        try {
            $result = $this->s3Client->getObject([
                'Bucket' => $this->bucketName,
                'Key'    => $key,
                'SaveAs' => $saveAs,
            ]);
            return $saveAs;
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error downloading file: ' . $e->getMessage());
            return false;
        }
    }

    // UPDATE: Update a file on S3 (by uploading a new version)
    public function updateFile($key, $newFilePath): mixed
    {
        return $this->uploadFile($key, $newFilePath);
    }

    // DELETE: Delete a file from S3
    public function deleteFile($key): mixed
    {
        try {
            $result = $this->s3Client->deleteObject([
                'Bucket' => $this->bucketName,
                'Key'    => $key,
            ]);
            return "File deleted successfully.";
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error deleting file: ' . $e->getMessage());
            return false;
        }
    }

    // LIST: List all files in the bucket
    public function listFiles(): mixed
    {
        try {
            $result = $this->s3Client->listObjects([
                'Bucket' => $this->bucketName,
            ]);
            return $result['Contents'] ?? [];
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error listing files: ' . $e->getMessage());
            return false;
        }
    }

    // Get the date stamp of an object on S3
    public function getFileTimestamp($key): mixed
    {
        try {
            $result = $this->s3Client->headObject([
                'Bucket' => $this->bucketName,
                'Key'    => $key,
            ]);
            return $result['LastModified'];
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error getting file timestamp: ' . $e->getMessage());
            return false;
        }
    }

    // Get the size of an object on S3, in bytes
    public function getFileSize($key): mixed
    {
        try {
            $result = $this->s3Client->headObject([
                'Bucket' => $this->bucketName,
                'Key'    => $key,
            ]);
            return $result['ContentLength'];
        } catch (RuntimeException $e) {
            error_log('AWS S3 Model: Error getting file size: ' . $e->getMessage());
            return false;
        }
    }
}