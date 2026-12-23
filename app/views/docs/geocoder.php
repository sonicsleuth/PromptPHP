<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Geocoder Model</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/docs">Go Back</a></p>

<h2>Using the US Census Geocoder</h2>
<p>
    The US Census Geocoder is a free online service that checks an address and returns its corrected form and its location
    (longitude and latitude). It covers addresses in the United States, Puerto Rico, and the U.S. Island Areas. To learn
    more, see
    <a href="https://geocoding.geo.census.gov/geocoder/">https://geocoding.geo.census.gov/geocoder/</a>.
</p>
<p>
    PromptPHP includes a Geocoder Model, located at <strong>/app/core/plugins/Geocoder.php</strong>. It is loaded in
    <strong>/app/init.php</strong>, so you can use it in any Controller. It has two methods:
</p>
<ul>
    <li><strong>geocodeSingleAddress()</strong> checks one address and returns the result as JSON.</li>
    <li><strong>geocodeMultipleAddresses()</strong> checks up to 10,000 addresses at once and returns the results as CSV
        (comma-separated values).</li>
</ul>
<br>
<p>
    The outputs on this page are live: the page sends these addresses to the Census Geocoder each time it loads. The code is
    in the geocoder() method of <strong>/app/controllers/Docs.php</strong>.
</p>

<h3>Checking a Single Address</h3>
<p>Pass the full address as one line of text:</p>
<pre><code class="language-php">$Geocoder = new Geocoder();

$single_address_input = "4600 Silver Hill Rd, Washington, DC 20233";

$single_address_output = $Geocoder->geocodeSingleAddress($single_address_input);
</code></pre>
<br>
<p>Output:</p>
<pre><code class="language-text"><?php
// Format the JSON so that it is easier to read. The output is false if the request failed.
echo $single_address_output === false
    ? 'The request failed. See the PHP error log for the reason.'
    : htmlspecialchars(json_encode(json_decode($single_address_output), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
?>
</code></pre>
<br>
<p>To use the result, convert the JSON to an array. The matches are in “addressMatches”, which is empty if none is found:</p>
<pre><code class="language-php">$result = json_decode($single_address_output, true);
$match = $result['result']['addressMatches'][0] ?? null;

if ($match) {
    echo $match['matchedAddress'];     // The corrected address
    echo $match['coordinates']['x'];   // Longitude
    echo $match['coordinates']['y'];   // Latitude
}
</code></pre>

<h3>Checking Multiple Addresses</h3>
<p>Pass an array of addresses:</p>
<pre><code class="language-php">$Geocoder = new Geocoder();

$multiple_address_input = [
    [
        'id' => '111',
        'street' => '1600 Amphitheatre Parkway',
        'city' => 'Mountain View',
        'state' => 'CA',
        'zip' => '94043',
    ],
    [
        'id' => '222',
        'street' => '1600 Pennsylvania Avenue',
        'city' => 'Washington',
        'state' => 'DC',
        'zip' => '20500',
    ],
    // Add more addresses as needed.
];

$multiple_address_output = $Geocoder->geocodeMultipleAddresses('temp_csv_filename', $multiple_address_input, 'destination.csv');
</code></pre>
<br>
<p>The method takes three values:</p>
<ul>
    <li><strong>A name for the temporary file.</strong> The Model writes the addresses to a file in the system's temporary
        directory, sends it, and then deletes it. It adds random characters to the name, so you can use the same name for
        every request.</li>
    <li><strong>The array of addresses.</strong></li>
    <li><strong>A name for the uploaded file.</strong> This is only the name that the Census Geocoder sees. No file with
        this name is saved on your server.</li>
</ul>
<br>
<p>Follow these rules for the addresses:</p>
<ul>
    <li>Give each address all five values, in this order: id, street, city, state, zip.</li>
    <li>The id and street are required, and each id must be unique. If you do not have one of the other values, use an empty
        string ('').</li>
    <li>You can use commas within a value. The Model adds the quotation marks that CSV needs.</li>
    <li>Send no more than 10,000 addresses at a time.</li>
</ul>
<br>
<p>Output:</p>
<pre><code class="language-text"><?php
echo $multiple_address_output === false
    ? 'The request failed. See the PHP error log for the reason.'
    : htmlspecialchars($multiple_address_output);
?>
</code></pre>
<br>
<p>
    Each line of the output is one address: its id, the address you sent, and whether a match was found. For a match, the
    line also has the type of match, the corrected address, and its longitude and latitude. The lines may not be in the order
    you sent them, so use the id to connect each result to your data.
</p>

<h3>Handling Errors</h3>
<p>
    If the request fails, both methods return false and write the reason to the PHP error log. Check for this with
    <strong>=== false</strong> before you use the output.
</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
