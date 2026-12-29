<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
 * Enable this INIT file by adding it to: public/index.php // Build front-loader
 *
 * AI GUIDANCE
 * - This file only loads classes. /public/index.php loads it after the config files, and then starts the application.
 * - Read /app/README.md before you change this file. It explains how the two files work together.
 * - Add a new core class or plugin here. Do not add Controllers, Models, Views, or Helpers.
 */

// COMPOSER LIBRARIES (used by the RabbitMQ, AWS S3, and BigQuery plugins, and available to your own code)
require_once '../vendor/autoload.php';

// REQUIRED SERVICES
require_once 'core/App.php';                // Front-loader
require_once 'core/Controller.php';         // Base Controller
require_once 'core/Model.php';              // Base Model (PDO DB Abstraction)

// OPTIONAL SERVICES
require_once 'core/plugins/Redis.php';      // Redis Cache
require_once 'core/plugins/RabbitMQ.php';   // RabbitMQ Message Broker
require_once 'core/plugins/AWS_S3.php';     // AWS S3 File Manager
require_once 'core/plugins/Geocoder.php';   // US CENSUS Geocoder API
require_once 'core/plugins/GCP_BigQuery.php'; // Google Cloud BigQuery
