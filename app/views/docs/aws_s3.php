<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Using AWS S3 Storage Service</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Using the AWS S3 Object Storage Service</h2>
<p>
    Amazon S3 stores files, called objects, in containers called buckets. PromptPHP includes an AWS S3 Model,
    <strong>AWS_S3_Model</strong>, for managing the files in one bucket. It is located at
    <strong>/app/core/plugins/AWS_S3.php</strong> and loaded in <strong>/app/init.php</strong>, so you can use it in any
    Controller.
</p>

<h3>Requirements</h3>
<ul>
    <li>An Amazon Web Services (AWS) account.</li>
    <li>An S3 bucket.</li>
    <li>An AWS access key and secret key with permission to list, read, write, and delete objects in that bucket.</li>
</ul>

<h3>Configuration</h3>
<p>
    Add your values to the <strong>.env</strong> file in the project root. If you do not have this file, copy
    <strong>.env-example</strong> and name the copy .env.
</p>
<pre><code class="language-text">AWS_BUCKET_NAME=your_bucket_name
AWS_REGION=your_bucket_region
AWS_VERSION=latest
AWS_ACCESS_KEY=your_access_key
AWS_SECRET_KEY=your_secret_key
</code></pre>
<br>
<p>
    Then apply the changes by running <strong>docker compose up -d</strong> in the project root. Docker reads the .env file
    and passes these values to PHP, as set up in the “environment” section of the “php” service in
    <strong>docker-compose.yml</strong>.
</p>
<p>
    <strong>Important:</strong> Keep your keys secret. Never write them in docker-compose.yml or your PHP files, because
    those files are saved in your repository. The .env file is not.
</p>

<h3>Loading the Model</h3>
<p>Create an instance of the Model in your Controller:</p>
<pre><code class="language-php">class MyController extends Controller
{
    private AWS_S3_Model $s3Manager;

    public function __construct()
    {
        $this->s3Manager = new AWS_S3_Model();
    }
}
</code></pre>

<h3>Managing Files</h3>
<p>
    Use the following methods in your Controller. The first argument is the name of the file in the bucket, which S3 calls
    its key. If there is an error, the method returns false and writes the error message to the PHP error log.
</p>
<p><strong>Upload a file</strong></p>
<pre><code class="language-php">$this->s3Manager->uploadFile('test-file.txt', '/path/to/local/file.txt');
</code></pre>
<br>
<p><strong>Download a file</strong></p>
<pre><code class="language-php">$this->s3Manager->downloadFile('test-file.txt', '/path/to/save/file.txt');
</code></pre>
<br>
<p><strong>Update a file</strong></p>
<pre><code class="language-php">// This replaces the file in the bucket.
$this->s3Manager->updateFile('test-file.txt', '/path/to/new/file.txt');
</code></pre>
<br>
<p><strong>Delete a file</strong></p>
<pre><code class="language-php">$this->s3Manager->deleteFile('test-file.txt');
</code></pre>
<br>
<p><strong>List the files in the bucket</strong></p>
<pre><code class="language-php">// This returns up to 1,000 files.
$files = $this->s3Manager->listFiles();
print_r($files);
</code></pre>
<br>
<p><strong>Get the date and time a file was last changed</strong></p>
<pre><code class="language-php">$timestamp = $this->s3Manager->getFileTimestamp('test-file.txt');
echo $timestamp;
</code></pre>
<br>
<p><strong>Get the size of a file in bytes</strong></p>
<pre><code class="language-php">$filesize = $this->s3Manager->getFileSize('test-file.txt');
echo $filesize;
</code></pre>
<br>

<h3>Try It</h3>
<p>
    After you complete the configuration above, open this link to test the Model with your own bucket:
    <a href="/docs/aws_s3_example" target="_blank">Try the AWS S3 Model</a>
</p>
<p>
    The example uploads the PromptPHP logo to your bucket, lists the files in the bucket, gets the logo's timestamp and
    size, and downloads a copy to <strong>/public/img/</strong>. The code is in the aws_s3_example() method of
    <strong>/app/controllers/Docs.php</strong>.
</p>
<p>If everything is working, the output looks like this:</p>
<pre><code class="language-text">File uploaded from: /public/img/PromptPHP.png

List of Files:
Array
(
    [0] => Array
        (
            [Key] => PromptPHP.png
            [LastModified] => Aws\Api\DateTimeResult Object
                (
                    [date] => 2026-12-23 03:17:09.000000
                    [timezone_type] => 2
                    [timezone] => Z
                )

            [ETag] => "abeea9ab4db2ffb1a57b65e53c50acd7"
            [Size] => 18641
            [StorageClass] => STANDARD
            [Owner] => Array
                (
                    [DisplayName] => your_owner_name
                    [ID] => your_owner_id
                )

        )

)

Timestamp of PromptPHP.png:
2026-12-23T03:17:09+00:00

Size of PromptPHP.png in bytes:
18641

File downloaded to: /public/img/PromptPHP-copy.png
</code></pre>
<br>
<p>
    If the upload fails instead, run <strong>docker compose logs php</strong> to see the reason. Check your AWS values and
    the permissions of your access key. After any change, run
    <strong>docker compose up -d</strong> again.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>

