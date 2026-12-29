<?php
/*
* -------------------------------------------------------------------
* GOOGLE CLOUD BIGQUERY SETTINGS
* Enable this config file by adding it to: public/index.php // Build front-loader
* -------------------------------------------------------------------
* GCP_PROJECT_ID         The Google Cloud project ID
* GCP_BIGQUERY_DATASET   The dataset for table names that do not include one
* GCP_BIGQUERY_LOCATION  The location of the dataset, such as US, EU, or us-east1
* GCP_KEY_FILE           The path of the service account key file inside the container, such as /srv/app/.gcp/key.json
*/
define('GCP_PROJECT_ID', $_ENV['GCP_PROJECT_ID']);
define('GCP_BIGQUERY_DATASET', $_ENV['GCP_BIGQUERY_DATASET']);
define('GCP_BIGQUERY_LOCATION', $_ENV['GCP_BIGQUERY_LOCATION']);
define('GCP_KEY_FILE', $_ENV['GCP_KEY_FILE']);
