<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/img/PromptPHP-dark.png">
  <img src="public/img/PromptPHP.png" alt="PromptPHP logo">
</picture>

# PromptPHP

An AI-native PHP MVC framework designed for prompt-driven application development, with structured Markdown documentation that enables AI agents to understand, extend, and build upon its architecture.

---

### Why Build with PHP and AI?

PHP runs about two-thirds of all websites whose programming language is known, according to [W3Techs](https://w3techs.com/technologies/details/pl-php). After three decades of use, there is a vast amount of public PHP code, documentation, and discussion for AI models to learn from.

That matters when you build with an AI agent. Research has found that AI models tend to [write better code in widely used languages](https://arxiv.org/abs/2208.08227) than in less common ones. Choosing a language that AI already knows well is a good practice, and it is the reason PromptPHP is built on PHP.

PromptPHP adds the other half: a simple, predictable structure and clear documentation written for AI agents as well as people. An agent brings its knowledge of PHP, and PromptPHP shows it how your application is organized.

---

### Easy Setup

- Prerequisites:
  - A general understanding of object-oriented programming in PHP.
  - The included Docker container, which builds a LAMP stack for PHP 8.5.12.
- Database configuration: see `/app/config/database.php`.
- General configuration: see the files in `/app/config/`.

### Includes

- **Setup/Migration:** sets up the MySQL database used by the examples in the documentation.
- **Redis** (Model plugin): an interface to a Redis in-memory data store, with a Redis server included.
- **RabbitMQ** (Model plugin): an interface to the RabbitMQ message broker, with a sample server included.
- **AWS S3** (Model plugin): an interface for managing objects on AWS S3.
- **Google Cloud BigQuery** (Model plugin): an interface for querying and changing data in BigQuery, with the same methods as the base Model.
- **Geocoder** (Model): a wrapper for the US Census Geocoder API that verifies addresses and returns their geolocation.
- **Debugger** (Helper): a utility for debugging your code.
- **Documentation** for each of the features above.

### Composer Packages

Composer installs these PHP packages, which are listed in `composer.json`. Any package not used by the framework is there for your own code.

| Package | What it does | Used by | Can you remove it? |
| --- | --- | --- | --- |
| `aws/aws-sdk-php` | Connects to Amazon Web Services | AWS S3 plugin (`/app/core/plugins/AWS_S3.php`) | Yes, if you do not use the AWS S3 plugin |
| `google/cloud-bigquery` | Connects to Google Cloud BigQuery | BigQuery plugin (`/app/core/plugins/GCP_BigQuery.php`) | Yes, if you do not use the BigQuery plugin |
| `php-amqplib/php-amqplib` | Sends and receives RabbitMQ messages | RabbitMQ plugin (`/app/core/plugins/RabbitMQ.php`) | Yes, if you do not use the RabbitMQ plugin |
| `mtdowling/jmespath.php` | Searches and extracts values from JSON data | AWS SDK; not used directly by the framework | Not while the AWS SDK is installed, because the SDK requires it |
| `league/csv` | Reads and writes CSV files | Not used by the framework | Yes |
| `phpmailer/phpmailer` | Sends email | Not used by the framework | Yes |

`composer.json` also requires two PHP extensions: `ext-curl`, which the Geocoder uses, and `ext-json`, which the API template and the AWS SDK use. Keep both.

- **To add a package:** run `docker compose exec php composer require vendor/package`, then add it to this table.
- **To remove a package:** check that your own code does not use it, run `docker compose exec php composer remove vendor/package`, then remove it from this table. If a plugin used it, turn off the plugin as described in `/app/README.md`.

## Documentation

This documentation is written for both developers and AI agents. Unless stated otherwise, every path that begins with `/app/` or `/public/` is relative to the root of this project.

### Conventions at a Glance

Follow these rules when adding to or changing an application built with PromptPHP. Each one is explained in the sections below.

- Put Controllers in `/app/controllers/`, Models in `/app/models/`, Views in `/app/views/`, and Helpers in `/app/helpers/`.
- Name Model and Controller files in CamelCase, and give the class exactly the same name as its file. For example, `UserHistory.php` contains `class UserHistory`.
- Write CamelCase Controller names in lowercase with hyphens in URLs. For example, `UserHistory` becomes `/user-history`.
- Extend the base `Controller` class for Controllers and the base `Model` class for Models.
- Use the base Model's methods for database queries instead of using PDO directly.
- Keep publicly accessible files, such as CSS and JavaScript, in `/public/`. Keep application code in `/app/`.
- Define custom URL routes in `/app/config/routes.php`.

## Preface

Model-view-controller (MVC) is a design pattern for relating a user interface to its underlying data models successfully and efficiently. An MVC framework provides the structure for building applications with this pattern.

Many developers value the MVC pattern because it lets them reuse object code and significantly reduces the time it takes to develop applications with user interfaces.

The pattern has three main components:

- A **Model** represents the underlying, logical structure of the data in an application and the high-level class associated with it. A Model does not contain any information about the user interface.
- A **View** represents the elements of the user interface: everything the user can see and respond to on the screen, such as buttons and display boxes.
- A **Controller** connects the Model and the View, and handles the communication between them.

## Requirements

- A general understanding of object-oriented programming in PHP.
- The included Docker container, which builds a LAMP stack for PHP 8.5.12.

## Running This MVC Framework on Your Local Computer

The project root contains a `Dockerfile` and a `docker-compose.yml` file for running a local virtual server on your computer. The `Dockerfile` builds a container with Debian, Apache, and PHP 8.5.12.

Docker is a convenience, not a requirement. You can run this MVC framework in any compatible hosting environment.

To start the framework with Docker:

1. Open a terminal in the project root, which is the directory that contains `docker-compose.yml`.
2. Run `docker compose up`.
3. The first time only, open a second terminal in the project root and run `docker compose exec php composer install`. This installs the PHP libraries that the framework needs.
4. Open a browser and go to http://localhost.

**Before you deploy:** set `ENVIRONMENT` to `production` in `/public/index.php`. This hides PHP errors, and turns off the database setup pages and the `phpinfo()` pages, which display passwords.

You do not have to restart the Docker container while editing code. Your changes take effect immediately.

## Features of This MVC Framework

- **Easy configuration:** each area, such as the database or routes, has its own config file.
- **Routing:** you specify the URLs that load your pages. For example:
  - List users: `http://www.example.com/users/list`
  - Get a product: `http://www.example.com/product/id/123`
  - Call an API for report data: `http://www.example.com/api/v1/sales-report`
- **A base Model:** an abstraction of PDO that any custom Model can extend.
- **An organized directory structure:** public files are kept separate from the core application.
- **Support for multiple languages:** the language is specified in the URL, for example `www.domain.com/en/user/123`.

The main files and directories are:

```
root/
    app/
        config/
            config.php - application configuration
            database.php - database connection settings
            routes.php - custom URL routing patterns
        controllers/
            Docs.php - the Controller that serves the documentation pages
        core/
            App.php - handles each request: parses the URL, applies routes, and calls the Controller
            Controller.php - the base Controller
            Model.php - the base Model
        helpers/
            view.php - functions for use within Views
        languages/
            en_lang.php
            fr_lang.php
            es_lang.php
        models/
            User.php - a sample data Model
            Session.php - database-managed PHP sessions
        views/
            common/
                footer.php - the shared page footer
                header.php - the shared page header
            docs/
                index.php - the main documentation page
            errors/
                404.php - the "Page not found" page
                500.php - the page for a failed database connection
        init.php - loads the core classes and optional plugins
    public/
        css/ - your styles
        js/ - your scripts
        index.php - the front-loader and environment configuration
        .htaccess - routes URLs to the front-loader
```

## URL Routing

By default, a URL maps directly to a Controller and one of its methods, in this format:

```
http://example.com/controller/method/param1/param2
```

Sometimes you may want a URL to call a different class or method from the one it would normally map to. For example, suppose you want your URLs to look like this:

```
example.com/product/1/
example.com/product/2/
example.com/product/3/
example.com/product/4/
```

Normally, the second segment of the URL is the method name, but in this example it is a product ID. To solve this, define a custom route that remaps the URL.

Add your custom routes to `/app/config/routes.php`.

If no Controller matches the URL, or the URL leaves out a value that the method requires, the "Page not found" page is displayed with status 404. To change its design, edit `/app/views/errors/404.php`.

**Note:** You do not have to pass every parameter in the URL. A URL can contain only `controller/method`, with the data sent by HTTP POST, for example from a form.

### Wildcards

A typical wildcard route looks like this:

```php
$route['product/:num'] = 'catalog/product_lookup/$1';
```

The array key is the URL pattern to match, and the array value is the destination. In this example, if the URL contains `product/` followed by a number, the `product_lookup` method of the `catalog` class is called instead. The matched number is passed to the method as `$1`.

You can match literal values, or use either of these wildcards:

- `(:num)` matches one or more digits.
- `(:any)` matches one or more characters of any kind, including `/`. It can therefore match several segments at once. To match a single segment, use the regular expression `([^/]+)` instead.

### Regular Expressions

You can also define routes with regular expressions. Any valid regular expression is allowed, including back-references. Write back-references with the dollar syntax (`$1`), not the double backslash syntax (`\\1`).

A typical regular expression route looks like this:

```php
$route['products/([a-z]+)/(\d+)'] = '$1/id_$2';
```

In this example, the URL `products/shirts/123` calls the `id_123` method of the `shirts` Controller class.

### Routing Rules

- **Do not use leading or trailing slashes** in a route's pattern or destination.
- **Routes match anywhere in the URL.** Matching is not case-sensitive and is not limited to the first segment. For example, a route for `journals` also matches `/admin/journals`. To match only at the start of the URL, begin the pattern with `^`, for example `^journals`.
- **Order matters.** Routes are checked in the order they are defined, so earlier routes take precedence over later ones.
- **Routes are not filters.** For example, a route for `foo/bar/(:num)` does not prevent the `bar` method of the `Foo` Controller from being called with a non-numeric value, if that is otherwise a valid URL.

### Routing Examples

Each of these examples is independent of the others.

```php
$route['journals'] = 'blogs';
```

In a URL that contains `journals`, that text is replaced with `blogs`. For example, `/journals` calls the `blogs` Controller class.

```php
$route['product/(:any)'] = 'catalog/product_lookup/$1';
```

A URL that contains `product/` followed by anything is remapped to the `product_lookup` method of the `catalog` Controller class. The matched value is passed to the method. If it contains a `/`, each segment is passed as a separate parameter.

```php
$route['product/(:num)'] = 'catalog/product_lookup_by_id/$1';
```

A URL that contains `product/` followed by a number is remapped to the `product_lookup_by_id` method of the `catalog` Controller class. The matched number is passed to the method.

## Models

Store the Models you create in the `/app/models/` directory. The file name MUST use the `CamelCase.php` format, and the class name MUST be identical to the file name without its extension. For example, `CamelCase.php` contains:

```php
class CamelCase extends Model
{
    // ...
}
```

The base Model, located at `/app/core/Model.php`, is an abstraction of PDO that any custom Model can extend. It does the heavy lifting of building a proper PDO database query and returning the results, if there are any.

For example, a custom Model can extend it like this:

```php
class User extends Model
{
    public function getUsers()
    {
        // Get all users.
        return $this->select("users");
    }

    public function getMaleUsers()
    {
        // Get only the users who match a condition.
        return $this->select("users", "gender = 'male'");
    }

    public function addUser($fname, $lname, $age, $gender)
    {
        // Add a new user.
        $data = [
            "fname"  => $fname,
            "lname"  => $lname,
            "age"    => $age,
            "gender" => $gender
        ];
        return $this->insert("users", $data);
    }
}
```

The base Model provides all the standard create, read, update, and delete (CRUD) functionality. Its code is fully commented, so refer to it for the details of each method.

**Important:** The base Model automatically maps the keys of the data array you pass in to the table's column names. Any key that does not match a column name is dropped.

Text is returned from the database exactly as it is stored. Escape it with `htmlspecialchars()` when you display it in a View. If a query fails, the method returns `false` and the reason goes to the PHP error log, which you can read with `docker compose logs php`.

### Selecting Records

There are two main methods for selecting records: `select()` and `selectOne()`. In the examples below, `$userModel` is an instance of the `User` Model.

Use `select()` to return multiple records:

```php
$users = $userModel->select('users', 'dept = 12');
print_r($users);
```

Output (simplified):

```
[
    ['name' => 'Bob', 'dept' => '12'],
    ['name' => 'Mary', 'dept' => '12'],
    ['name' => 'Sue', 'dept' => '12'],
]
```

You can then loop through the records:

```php
foreach ($users as $user) {
    echo "Employee: " . $user['name'] . "\r\n";
}
```

Output:

```
Employee: Bob
Employee: Mary
Employee: Sue
```

Use `selectOne()` to return a single record:

```php
$user = $userModel->selectOne('users', 'id = 100');
print_r($user);
```

Output (simplified):

```
['name' => 'Bob', 'id' => '100']
```

You can then use the values from that record directly:

```php
echo "Welcome " . $user['name'];
```

Output:

```
Welcome Bob
```

## Views

Views are the presentation part of the MVC pattern: they define the design and layout of a page.

The View Helper, located at `/app/helpers/view.php`, provides the functions described in this section. Load it in your Controller with `$this->load_helper(['view'])`, as shown in the [Controllers](#controllers) section.

### Extending a View

Some parts of a page, such as the header and footer, are often reused. The `extend_view()` function lets you add these View fragments to your View. In this example, a typical View adds the common header and footer from the `/app/views/common/` directory:

```php
<?php extend_view(['common/header'], $data) ?>

... the main body of your HTML page ...

<?php extend_view(['common/footer'], $data) ?>
```

The second parameter, `$data`, passes an array of data to the View fragment. It is required, so pass an empty array (`[]`) if the fragment does not need any data.

You can organize the directories under `/app/views/` however you like, as long as you specify the path when you load a View from a Controller or extend it within another View. For example:

```php
extend_view(['reports/daily/common/header'], $data);
extend_view(['reports/weekly/common/header'], $data);
```

**Note:** Do not include the file extension of the View. The View MUST be a PHP file.

### Loading Styles and Scripts

The `load_style()` function loads a list of CSS files from the `/public/css/` directory. Do not include the `.css` file extension.

```php
load_style(['reset', 'main']);
```

The `load_script()` function loads a list of JavaScript files from the `/public/js/` directory. Do not include the `.js` file extension.

```php
load_script(['main', 'other']);
```

## Controllers

To understand how Controllers work, recall how a URL is formatted. Suppose we need to query information about a user and display it in a report:

```
http://www.acme.com/users/report/123
```

This URL calls the `report` method of the `Users` Controller class and passes it the value `123`, which is the user's ID.

The Controller might look like this:

```php
class Users extends Controller
{
    public function __construct()
    {
        // Load the View Helper, which the Views loaded by this class will need.
        $this->load_helper(['view']);

        // You can also preload Models here as properties of the Controller class
        // if its methods use them frequently. However, it is more efficient to
        // instantiate a Model within the method that needs it, as shown below.
    }

    // Load the home page if the URL does not specify a method.
    public function index()
    {
        $this->view('home/index');
    }

    // Get a user's data and pass it to the "user_profile" View.
    public function report($user_id)
    {
        // Load the User Model so that we can query the database.
        $userModel = $this->model('User');

        // Get this user. Use selectOne() because we expect a single record.
        $bind = [':id' => $user_id];
        $record = $userModel->selectOne('users', 'id = :id', $bind);

        // Prepare the values to pass to the View.
        $data = [
            'user' => $record,
            'is_admin' => 'yes' // Some other arbitrary value.
        ];

        // Load the View. The second argument, $data, is optional and is only
        // required when passing data to the View.
        $this->view('reports/user_profile', $data);
    }
}
```

### Using Data in a View

Suppose the database returns this record for `http://www.acme.com/users/report/123`:

```php
['name' => 'Bob Smith', 'age' => '24', 'email' => 'bobsmith@example.com']
```

Within your View file, you can access these values in either of two ways:

- Through the `$data` array, using its key names.
- Through a variable that is automatically created for each key in the `$data` array.

```php
echo $data['user']['name']; // Outputs "Bob Smith"
echo $user['name'];         // Also outputs "Bob Smith"
```

Both options are available because developers have different style preferences.

**Note:** The names `data`, `view`, and `viewFile` are reserved, so read a key with one of those names through the `$data` array, for example `$data['view']`.

### Controller Names and Sub-directories in URLs

- When a Controller class has a multi-word name, such as `UserHistory`, hyphenate the name in the URL: `/user-history/method/param1/param2`.
- When a Controller is in a sub-directory of `/app/controllers/`, include the sub-directory in the URL: `/directory/user-history/method/param1/param2`.

You can also use custom routing to hide a sub-directory. See the [URL Routing](#url-routing) section above.

## Global Variables and Constants

To use global variables and constants in your application:

1. Add your constants, variables, arrays, and so on to the Globals Helper file, `/app/helpers/globals.php`. See that file for examples.
2. Load the Helper in your Controller:

```php
class MyController extends Controller
{
    public function __construct()
    {
        $this->load_helper(['globals']);
    }
}
```

## Sessions

You can use the Session Model in your Controllers to store session data in the database, so that the data persists between browser sessions.

### Setting Up Your Database

1. Set your database configuration in `/app/config/database.php`.
2. Create the following MySQL table in your database:

```sql
CREATE TABLE sessions (
    session_id CHAR(32) NOT NULL,
    session_data MEDIUMTEXT NOT NULL,
    session_lastaccesstime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (session_id)
);
```

### Using Sessions

The Session Model first checks whether the browser sent a session cookie that matches a record in the database. If it did, the PHP session is loaded with the data stored in that record. If not, a new session database record and cookie are created. A session is deleted after one day without a request.

The following example is available at `/docs/session`. You must set up your database first, as described above.

```php
class Docs extends Controller
{
    public function session()
    {
        // Add the following line to enable database sessions.
        // You do NOT need to call session_start() before using PHP sessions.
        $this->model('Session');

        // Use PHP sessions as normal.
        $_SESSION['fname'] = 'Walter';
        $_SESSION['lname'] = 'Smith';
        $_SESSION['title'] = 'Sales Manager';

        // Display the session data.
        echo "<pre>";
        echo "GET ALL SESSION DATA:" . PHP_EOL;
        print_r($_SESSION);
    }
}
```

Loading http://localhost/docs/session generates the following output:

```
GET ALL SESSION DATA:
Array
(
    [fname] => Walter
    [lname] => Smith
    [title] => Sales Manager
)
```

The output also includes any other values already stored in your session.

For debugging, you can use the Session Model's `getSessionData()` method to get every session record stored in the database:

```php
$session = $this->model('Session');
print_r($session->getSessionData());
```

### Troubleshooting Sessions in Google Chrome

- **Symptoms:**
  - Empty records are saved in the `sessions` table described above.
  - The website appears to lose your session cookie (`PHPSESSID`).
- **Cause:** A known bug in Chrome. When Chrome requests the site's `favicon.ico` icon and does not receive it, Chrome destroys the current session cookie.
- **Solution:** Add a `favicon.ico` file to the `/public/` directory.

## Language Dictionaries

Specify the default language and the available languages in `/app/config/config.php`:

```php
$config['default_language'] = 'en';
$config['available_languages'] = ['en', 'fr', 'es'];
```

### Setting Up Language Dictionaries

For each language in `$config['available_languages']`, you must create a language file in the `/app/languages/` directory. Name the file with the language code followed by `_lang.php`, for example `en_lang.php`.

The framework includes three language files to get you started: English, French, and Spanish.

```
/app/languages/en_lang.php
/app/languages/fr_lang.php
/app/languages/es_lang.php
```

Each language file defines an array. Each key is a term in your native language, and each value is the translation of that term. You can define as many terms as you need, but every language file must contain an identical list of keys.

For example, with English as the native language:

**/app/languages/en_lang.php**

```php
define('LANG', [
    'Welcome' => 'Welcome',
    'Hello' => 'Hello',
    'Subscribe' => 'Subscribe',
]);
```

**/app/languages/es_lang.php**

```php
define('LANG', [
    'Welcome' => 'Bienvenido',
    'Hello' => 'Hola',
    'Subscribe' => 'Suscribirse',
]);
```

### Creating Links with the Current Language

In your Controller or View file, include the Language Helper file. Then pass the URL to the `language_url()` function:

```php
require_once('../app/helpers/language.php');
echo language_url('/docs/language'); // Output when the current language is English: /en/docs/language
```

## Message Logs

The optional Log Model, located at `/app/models/Log.php`, logs messages from your scripts.

The Log Model stores your messages in a database table called `logs`. Create that table in your database with the following SQL statement:

```sql
CREATE TABLE logs
(
    event_type     varchar(45)                        NULL,
    event_message  text                               NULL,
    event_script   varchar(255)                       NULL,
    event_datetime datetime DEFAULT CURRENT_TIMESTAMP NULL
);
```

The Log Model can also write messages to local files. See [Logging to a Local File](#logging-to-a-local-file) below.

### Logging a Message

First, load the Log Model in your Controller:

```php
$this->log = $this->model('Log');
```

Then add the following line wherever you want to record a message:

```php
$this->log->addMessage($event_type, $event_script, $event_message);
```

The `addMessage()` method takes these values:

- `$event_type`: any classification you choose, such as `error`, `success`, or `warning`.
- `$event_script`: the name of the script (file) that sent the message.
- `$event_message`: the message. A good format to use is `ClassName::MethodName::message`.

### Logging to a Local File

Local log files are useful when you are working on your own computer, because you can read them without access to the `logs` table in your database. To write a message to a local file, call the `writeMessageToLocalLogFile()` method:

```php
$this->log->writeMessageToLocalLogFile($event_type, $event_script, $event_message);
```

It takes the same values as `addMessage()`, and works as follows:

- It writes only when the `ENVIRONMENT` environment variable is set to `localhost` for PHP. The included `docker-compose.yml` does not pass this variable to the PHP container, so add `ENVIRONMENT: localhost` to the `environment` section of the `php` service, then run `docker compose up -d`.
- It writes to the `logs/` directory in the project root (`/srv/app/logs/` in the Docker container), and creates the directory if it does not exist.
- It uses a separate file for each event type, such as `logs/error.log`.

**Note:** `addMessage()` always writes to the database. When the `ENVIRONMENT` environment variable is set to `localhost`, as described above, it also writes the message to the local file. This is not the `ENVIRONMENT` constant in `/public/index.php`. Call `writeMessageToLocalLogFile()` directly when you want only the local file.

(end of documentation)
