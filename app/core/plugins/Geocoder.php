<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * Geocoder
 *
 * This Model is wrapper around the US CENSUS Geocoder API.
 * This allows you to get a complete/correct address with Geo-location.
 *
 * There are two methods:
 * geocodeMultipleAddresses() - Input is a CSV file, Output is a CSV file (data stream) - Limited to 10,000 records per file.
 * geocodeSingleAddress() - Input is a STRING, Output is JSON.
 *
 * AI GUIDANCE
 * - Create it with "new Geocoder()". It needs internet access, but no API key. It covers US addresses only.
 * - On a failure, both methods return false and write the message to the PHP error log. Compare the result with
 *   === false before you decode or read it.
 * - An address that is not found is not an error. The list of matches is empty.
 * - Each request can take several seconds. Save the results instead of asking for the same address again.
 * - See /app/core/README.md for the other plugins, and /docs/geocoder for the documentation page.
 */

class Geocoder {

    private string $geocoder_api_url;

    public function __construct()
    {
        // US CENSUS Geocoder API Endpoint. Ref: https://geocoding.geo.census.gov/geocoder/
        $this->geocoder_api_url = 'https://geocoding.geo.census.gov/geocoder/locations/addressbatch';
    }

    /**
     * @param string $temp_filename
     * @param array $address_records
     * @return bool
     */
    private function makeCSV(string $temp_filename, array $address_records): bool
    {
        $fp = fopen($temp_filename, 'w');

        if ($fp === false) {
            return false;
        }

        foreach ($address_records as $record) {
            fputcsv($fp, $record, ',', '"', '');
        }

        fclose($fp);

        return true;
    }

    /**
     * @param string $source_filename Prefix for the name of the temporary file
     * @param array $address_records
     * @param string $destination_filename Name that the Census Geocoder sees for the uploaded file
     * @return string|bool
     */
    public function getMultipleAddresses(string $source_filename, array $address_records, string $destination_filename): string|bool
    {
        // Create a uniquely named file in the system's private temporary directory, outside the public web directory.
        $temp_file = tempnam(sys_get_temp_dir(), basename($source_filename));

        if ($temp_file === false) {
            return false;
        }

        try {
            if (!$this->makeCSV($temp_file, $address_records)) {
                return false;
            }

            $data = array(
                'benchmark' => 'Public_AR_Current',
                'vintage' => 'ACS2019_Current',
                'format' => 'csv',
                'addressFile' => new CURLFile($temp_file, 'text/csv', $destination_filename),
            );

            $ch = curl_init($this->geocoder_api_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  // Seconds to wait for a connection
            curl_setopt($ch, CURLOPT_TIMEOUT, 300);        // Seconds to wait for the result. A large batch is slow.

            return $this->sendRequest($ch);
        } finally {
            // Always delete the file, even if the request fails.
            unlink($temp_file);
        }
    }

    /**
     * @param string $source_filename Prefix for the name of the temporary file
     * @param array $address_records
     * @param string $destination_filename Name that the Census Geocoder sees for the uploaded file
     * @return string|bool
     */
    public function geocodeMultipleAddresses(string $source_filename, array $address_records, string $destination_filename): string|bool
    {
        return $this->getMultipleAddresses($source_filename, $address_records, $destination_filename);
    }

    /**
     * @param string $address
     * @return string|bool
     */
    public function geocodeSingleAddress(string $address): string|bool
    {
        // Address format: “4600 Silver Hill Rd, Washington, DC 20233”
        $url = "https://geocoding.geo.census.gov/geocoder/locations/onelineaddress" .
                "?address=" . urlencode($address).
                "&benchmark=4" .
                "&format=json";

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);  // Return the response as a string
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);           // Optional: Set a timeout
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);  // Optional: Follow redirects

        return $this->sendRequest($curl);
    }

    /**
     * @param CurlHandle $curl
     * @return string|bool
     *
     * Send a request, and return the response. If it fails, log the reason and return false.
     */
    private function sendRequest(CurlHandle $curl): string|bool
    {
        $response = curl_exec($curl);

        if ($response === false) {
            error_log('Geocoder: Curl error: ' . curl_error($curl));
            return false;
        }

        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($status >= 400) {
            error_log("Geocoder: The US Census service returned status $status.");
            return false;
        }

        return $response;
    }
}
