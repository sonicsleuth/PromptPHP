<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="author" content="Richard Soares">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptPHP - Documentation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Montserrat:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <?php load_style(['reset','prism','main']) ?>
</head>
<body>
<?php extend_view(['common/header'], $data) ?>

<p><a href="/">Go Home</a></p>

<img src="/img/PromptPHP.png" alt="PromptPHP Logo">

<h2>Preface</h2>
<p>
    Model-view-controller (MVC) is a design pattern for relating a user interface to its underlying data models
    successfully and efficiently. An MVC framework provides the structure for building applications with this pattern.
</p>
<p>
    Many developers value the MVC pattern because it lets them reuse object code and significantly reduces the time
    it takes to develop applications with user interfaces.
</p>
<p>
    The pattern has three main components:
</p>
<ul>
    <li>A <strong>Model</strong> represents the underlying, logical structure of the data in an application.
        It does not contain any information about the user interface.</li>
    <li>A <strong>View</strong> represents the elements of the user interface: everything the user can see and
        respond to on the screen, such as buttons and display boxes.</li>
    <li>A <strong>Controller</strong> connects the Model and the View, and handles the communication between them.</li>
</ul>
<br>
<p>
    Unless stated otherwise, every path on this page that begins with <strong>/app/</strong> or <strong>/public/</strong>
    is relative to the root of this project.
</p>

<a id="requirements"></a>
<h2>Requirements</h2>
<ul>
    <li>A general understanding of object-oriented programming in PHP.</li>
    <li>The included Docker container, which builds a LAMP stack for PHP.</li>
</ul>
<br>
<p>
    If you develop a new core class (see <strong>/app/core/</strong>), you must load it in <strong>/app/init.php</strong>.
</p>

<a id="start"></a>
<h2>Getting Started</h2>
<p>
    The project root contains a <strong>Dockerfile</strong> and a <strong>docker-compose.yml</strong> file for running
    a local Docker container on your computer. Docker is a convenience, not a requirement. You can run this framework
    in any compatible hosting environment.
</p>
<p>If you have Docker installed:</p>
<ul>
    <li>Open a terminal in the project root, which is the directory that contains <strong>docker-compose.yml</strong>.</li>
    <li>Run <strong>docker compose up</strong>.</li>
    <li>The first time only, open a second terminal in the project root and run
        <strong>docker compose exec php composer install</strong>. This installs the PHP libraries that the framework
        needs.</li>
    <li>Open a web browser and go to <a href="http://localhost"><strong>http://localhost</strong></a>.</li>
</ul>
<br>
<p>
    You do not have to restart the Docker container while editing code. Your changes take effect immediately.
</p>

<a id="setup"></a>
<h2>Setting Up the Database</h2>
<p>
    PromptPHP can create the MySQL tables used by this documentation and fill them with sample data.
    To begin, open a web browser and go to <a href="http://localhost/setup"><strong>http://localhost/setup</strong></a>.
</p>

<a id="features"></a>
<h2>Features of This MVC Framework</h2>
<ul>
    <li>
        <strong>Easy configuration:</strong> each area, such as the database or routes, has its own config file.
    </li>
    <li>
        <strong>Routing:</strong> you specify the URLs that load your pages. For example:
        <ul>
            <li>Get a list of users: http://www.example.com/users/list</li>
            <li>Get a product: http://www.example.com/product/id/123</li>
            <li>Call an API for report data: http://www.example.com/api/v1/sales-report</li>
        </ul>
    </li>
    <li>
        <strong>A base Model:</strong> an abstraction of PHP's PDO that any custom Model can extend.
    </li>
    <li>
        <strong>Support for multiple languages:</strong> the language is specified in the URL,
        for example www.domain.com/<strong>en</strong>/user/123.
    </li>
    <li>
        <strong>An organized directory structure:</strong> public files are kept separate from the core application.
        The main files and directories are shown below.
    </li>
</ul>
<pre><code class="language-text">root
    /app
        /config
            config.php - application configuration
            database.php - database connection settings
            routes.php - custom URL routing patterns
        /controllers
            Docs.php - the Controller that serves this documentation
        /core
            App.php - matches each URL to a Controller and method
            Controller.php - the base Controller
            Model.php - the base Model
        /helpers
            view.php - functions for use within Views
        /languages
            en_lang.php
            fr_lang.php
            es_lang.php
        /models
            User.php - a sample data Model
            Session.php - database-managed PHP sessions
            Log.php - message logging
        /views
            /common
                footer.php - the footer of this page
                header.php - the header of this page
            /docs
                index.php - this page
            /errors
                404.php - the "Page not found" page
                500.php - the page for a failed database connection
        init.php - loads the core classes and optional plugins
    /public
        /css - your styles
        /js - your scripts
        index.php - the front-loader and environment configuration
        .htaccess - routes URLs to the front-loader
</code></pre>

<a id="routing"></a>
<h2>URL Routing</h2>
<p>
    By default, a URL maps directly to a Controller and one of its methods, in this format:
</p>
<pre><code class="language-text">http://example.com/controller/method/param1/param2</code></pre>
<p>
    Sometimes you may want a URL to call a different class or method from the one it would normally map to.
    For example, suppose you want your URLs to look like this:
</p>
<pre><code class="language-text">example.com/product/1/
example.com/product/2/
example.com/product/3/
example.com/product/4/
</code></pre>
<p>
    Normally, the second segment of the URL is the method name, but in this example it is a product ID.
    To solve this, define a custom route that remaps the URL.
</p>
<p>
    Add your custom routes to <strong>/app/config/routes.php</strong>.
</p>
<p>
    <strong>Note:</strong> You do not have to pass every parameter in the URL. A URL can contain only
    controller/method, with the data sent by HTTP POST, for example from a form.
</p>

<h3>Wildcards</h3>
<p>A typical wildcard route looks like this:</p>
<pre><code class="language-php">$route['product/:num'] = 'catalog/product_lookup/$1';</code></pre>
<p>
    The array key is the URL pattern to match, and the array value is the destination. In this example, if the URL
    contains “product/” followed by a number, the “product_lookup” method of the “catalog” class is called instead.
    The matched number is passed to the method as $1.
</p>
<p>You can match literal values, or use either of these wildcards:</p>
<ul>
    <li><strong>:num</strong> matches one or more digits.</li>
    <li><strong>:any</strong> matches one or more characters of any kind, including “/”. It can therefore match
        several segments at once. To match a single segment, use the regular expression ([^/]+) instead.</li>
</ul>
<br>
<p>
    You can write a wildcard with or without parentheses: (:num) and :num match the same text. However, each pair of
    parentheses you add also counts as a back-reference. When a route has more than one wildcard, leave the
    parentheses out so that $1 is the first wildcard, $2 is the second, and so on.
</p>

<h3>Regular Expressions</h3>
<p>
    You can also define routes with regular expressions. Any valid regular expression is allowed, including
    back-references. Write back-references with the dollar syntax ($1), not the double backslash syntax (\\1).
</p>
<p>A typical regular expression route looks like this:</p>
<pre><code class="language-php">$route['products/([a-z]+)/(\d+)'] = '$1/id_$2';</code></pre>
<p>
    In this example, the URL products/shirts/123 calls the “id_123” method of the “shirts” Controller class.
</p>

<h3>Routing Rules</h3>
<ul>
    <li><strong>Do not use leading or trailing slashes</strong> in a route's pattern or destination.</li>
    <li><strong>Routes match anywhere in the URL.</strong> Matching is not case-sensitive and is not limited to the
        first segment. For example, a route for “journals” also matches /admin/journals. To match only at the start of
        the URL, begin the pattern with ^, for example ^journals.</li>
    <li><strong>Order matters.</strong> Routes are checked in the order they are defined, so earlier routes take
        precedence over later ones.</li>
    <li><strong>Routes are not filters.</strong> For example, a route for foo/bar/(:num) does not prevent the “bar”
        method of the “Foo” Controller from being called with a non-numeric value, if that is otherwise a valid URL.</li>
</ul>

<h3>Routing Examples</h3>
<p>Each of these examples is independent of the others.</p>
<pre><code class="language-php">$route['journals'] = 'blogs';</code></pre>
<p>
    In a URL that contains “journals”, that text is replaced with “blogs”. For example, /journals calls the “blogs”
    Controller class.
</p>
<pre><code class="language-php">$route['product/(:any)'] = 'catalog/product_lookup/$1';</code></pre>
<p>
    A URL that contains “product/” followed by anything is remapped to the “product_lookup” method of the “catalog”
    Controller class. The matched value is passed to the method. If it contains a “/”, each segment is passed as a
    separate parameter.
</p>
<pre><code class="language-php">$route['product/(:num)'] = 'catalog/product_lookup_by_id/$1';</code></pre>
<p>
    A URL that contains “product/” followed by a number is remapped to the “product_lookup_by_id” method of the
    “catalog” Controller class. The matched number is passed to the method.
</p>

<a id="models"></a>
<h2>Models</h2>
<p>
    Store the Models you create in the <strong>/app/models/</strong> directory. The file name MUST use the
    <strong>CamelCase.php</strong> format, and the class name MUST be identical to the file name without its extension.
    For example, CamelCase.php contains:
</p>
<pre><code class="language-php">class CamelCase extends Model
{
    // ...
}</code></pre>
<p>
    <strong>Important:</strong> Do not give a Controller and a Model the same name, because their class names will
    collide. To avoid this, make your Controller names plural, such as <strong>Users</strong>, and your Model names
    singular, such as <strong>User</strong>.
</p>
<p>
    The base Model, located at <strong>/app/core/Model.php</strong>, is an abstraction of PDO that any custom Model can
    extend. It does the heavy lifting of building a proper PDO database query and returning the results, if there are any.
</p>
<p>For example, a custom Model can extend it like this:</p>
<pre><code class="language-php">class User extends Model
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
</code></pre>
<p>
    The base Model provides all the standard create, read, update, and delete (CRUD) functionality. Its code is fully
    commented, so refer to it for the details of each method.
</p>
<p>
    <strong>Important:</strong> When you insert or update a record, the base Model automatically maps the keys of the
    data array you pass in to the table's column names. Any key that does not match a column name is dropped.
</p>
<p>
    Text is returned from the database exactly as it is stored. Escape it with htmlspecialchars() when you display it in a
    View. If a query fails, the method returns false and the reason goes to the PHP error log, which you can read with
    <strong>docker compose logs php</strong>.
</p>

<h3>Selecting Records</h3>
<p>
    There are three methods for selecting records: <strong>select()</strong>, <strong>selectOne()</strong>, and
    <strong>selectExtended()</strong>. In the examples below, $userModel is an instance of the User Model, and the
    output is simplified.
</p>
<p>
    <strong>select()</strong> - Use this method to return multiple records. For example:
</p>
<pre><code class="language-php">// Use select() to return multiple records.
$users = $userModel->select('users', 'dept = :dept', [':dept' => 12]);
print_r($users);
// OUTPUT:
[
    ['name' => 'Bob', 'dept' => '12'],
    ['name' => 'Mary', 'dept' => '12'],
    ['name' => 'Sue', 'dept' => '12'],
]

// Loop through the records.
foreach ($users as $user) {
    echo "Employee: " . $user['name'] . "\r\n";
}
// OUTPUT:
Employee: Bob
Employee: Mary
Employee: Sue
</code></pre>
<br>
<p>
    <strong>selectOne()</strong> - Use this method to return a single record. For example:
</p>
<pre><code class="language-php">// Use selectOne() to return a single record.
$user = $userModel->selectOne('users', 'id = :id', [':id' => 12]);
print_r($user);
// OUTPUT:
['name' => 'Bob Smith', 'id' => '12']

// Display a value from this record.
echo "Welcome " . $user['name'];
// OUTPUT:
Welcome Bob Smith
</code></pre>
<br>
<p>
    <strong>selectExtended()</strong> - Use this method when you need custom SQL, such as a table JOIN. Like select(),
    it returns a list of records, even when only one record matches. For example:
</p>
<pre><code class="language-php">// Use selectExtended() to run custom SQL.
$users = $userModel->selectExtended('SELECT id, name FROM users WHERE id = :id', [':id' => 12]);
print_r($users);
// OUTPUT:
[
    ['id' => '12', 'name' => 'Bob Smith'],
]

// Display a value from the first record.
echo "Welcome " . $users[0]['name'];
// OUTPUT:
Welcome Bob Smith
</code></pre>

<a id="views"></a>
<h2>Views</h2>
<p>
    Views are the presentation part of the MVC pattern: they define the design and layout of a page.
</p>
<p>
    The View Helper, located at <strong>/app/helpers/view.php</strong>, provides the functions described in this section.
    Load it in your Controller with <strong>$this->load_helper(['view'])</strong>, as shown in the
    <a href="#controllers">Controllers section</a> below.
</p>

<h3>Extending a View</h3>
<p>
    Some parts of a page, such as the header and footer, are often reused. The <strong>extend_view()</strong> function
    lets you add these View fragments to your View. In this example, a typical View adds the common header and footer
    from the <strong>/app/views/common/</strong> directory:
</p>
<pre><code class="language-php">&lt;?php extend_view(['common/header'], $data) ?>

... the main body of your HTML page ...

&lt;?php extend_view(['common/footer'], $data) ?></code></pre>
<p>
    The second parameter, <strong>$data</strong>, passes an array of data to the View fragment. It is required, so pass
    an empty array ([]) if the fragment does not need any data.
</p>
<p>
    You can organize the directories under <strong>/app/views/</strong> however you like, as long as you specify the
    path when you load a View from a Controller or extend it within another View. For example:
</p>
<pre><code class="language-php">extend_view(['reports/daily/common/header'], $data);
extend_view(['reports/weekly/common/header'], $data);</code></pre>
<p>
    <strong>Note:</strong> Do not include the file extension of the View. The View MUST be a PHP file.
</p>

<h3>Loading Styles and Scripts</h3>
<p>
    The <strong>load_style()</strong> function loads a list of CSS files from the <strong>/public/css/</strong>
    directory. Do not include the “.css” file extension.
</p>
<pre><code class="language-php">load_style(['reset', 'main']);</code></pre>
<p>
    The <strong>load_script()</strong> function loads a list of JavaScript files from the <strong>/public/js/</strong>
    directory. Do not include the “.js” file extension.
</p>
<pre><code class="language-php">load_script(['main', 'other']);</code></pre>
<p>
    For a complete example of passing data to a View, see
    <a href="/examples/passing_data">Example for passing values into Views</a>.
</p>

<a id="controllers"></a>
<h2>Controllers</h2>
<p>
    To understand how Controllers work, recall how a URL is formatted. Suppose we need to query information about a user
    and display it in a report:
</p>
<pre><code class="language-text">http://www.acme.com/users/report/123</code></pre>
<p>
    This URL calls the “report” method of the “Users” Controller class and passes it the value “123”, which is the
    user's ID.
</p>
<p>The Controller might look like this:</p>
<pre><code class="language-php">class Users extends Controller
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
</code></pre>

<h3>Using Data in a View</h3>
<p>
    Suppose the database returns this record for http://www.acme.com/users/report/123:
</p>
<pre><code class="language-php">['name' => 'Bob Smith', 'age' => '24', 'email' => 'bobsmith@example.com']</code></pre>
<p>
    Within your View file, you can access these values in either of two ways:
</p>
<ul>
    <li>Through the $data array, using its key names.</li>
    <li>Through a variable that is automatically created for each key in the $data array.</li>
</ul>
<pre><code class="language-php">echo $data['user']['name']; // Outputs "Bob Smith"
echo $user['name'];         // Also outputs "Bob Smith"</code></pre>
<p>
    Both options are available because developers have different style preferences.
</p>
<p>
    <strong>Note:</strong> The names <strong>data</strong>, <strong>view</strong>, and <strong>viewFile</strong> are
    reserved, so read a key with one of those names through the $data array, for example $data['view'].
</p>
<p>
    For a complete example of passing data to a View, see
    <a href="/examples/passing_data">Example for passing values into Views</a>.
</p>

<h3>Controller Names and Sub-directories in URLs</h3>
<ul>
    <li>When a Controller class has a multi-word name, such as “UserHistory”, hyphenate the name in the URL:
        <strong>/user-history/</strong>method/param1/param2</li>
    <li>When a Controller is in a sub-directory of <strong>/app/controllers/</strong>, include the sub-directory in the
        URL: <strong>/directory/user-history/</strong>method/param1/param2</li>
</ul>
<br>
<p>
    You can also use custom routing to hide a sub-directory. See the <a href="#routing">URL Routing section</a> above.
</p>

<a id="sessions"></a>
<h2>Sessions</h2>
<p>
    You can use the Session Model in your Controllers to store session data in the database, so that the data persists
    between browser sessions.
</p>
<p>
    The Session Model first checks whether the browser sent a session cookie that matches a record in the database. If
    it did, the PHP session is loaded with the data stored in that record. If not, a new session database record and
    cookie are created. A session is deleted after one day without a request.
</p>

<h3>Setting Up Your Database for Sessions</h3>
<ul>
    <li>Set your database configuration in <strong>/app/config/database.php</strong>.</li>
    <li>Create the following MySQL table in your database. If you completed the <a href="#setup">database setup</a>
        step above, this table already exists.</li>
</ul>
<pre><code class="language-text">CREATE TABLE sessions (
    session_id CHAR(32) NOT NULL,
    session_data MEDIUMTEXT NOT NULL,
    session_lastaccesstime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (session_id)
);
</code></pre>

<h3>Using Sessions</h3>
<p>
    To run the following example, go to <a href="/docs/session">/docs/session</a>. The code is in these files:
</p>
<ul>
    <li><strong>/app/controllers/Docs.php</strong> - the session() method</li>
    <li><strong>/app/models/Session.php</strong> - the Session Model</li>
</ul>
<pre><code class="language-php">class Docs extends Controller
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
        echo "&lt;pre>";
        echo "GET ALL SESSION DATA:" . PHP_EOL;
        print_r($_SESSION);
    }
}
</code></pre>
<p>
    The panel below shows the data currently in your own session. It is empty until you run the example. After you run
    it, reload this page to see the values it stored.
</p>
<pre><code class="language-text">GET ALL SESSION DATA:
<?php
echo htmlspecialchars(print_r($_SESSION, true));
?>
</code></pre>
<p>
    For debugging, you can use the Session Model's <strong>getSessionData()</strong> method to get every session record
    stored in the database:
</p>
<pre><code class="language-php">$session = $this->model('Session');
print_r($session->getSessionData());</code></pre>

<h3>Troubleshooting Sessions in Google Chrome</h3>
<ul>
    <li><strong>Symptom 1:</strong> Empty records are saved in the sessions table described above.</li>
    <li><strong>Symptom 2:</strong> The website appears to lose your session cookie (PHPSESSID).</li>
    <li><strong>Cause:</strong> A known bug in Chrome. When Chrome requests the site's favicon.ico icon and does not
        receive it, Chrome destroys the current session cookie.</li>
    <li><strong>Solution:</strong> Add a favicon.ico file to the <strong>/public/</strong> directory.</li>
</ul>

<a id="logs"></a>
<h2>Message Logs</h2>
<p>
    The optional Log Model, located at <strong>/app/models/Log.php</strong>, logs messages from your scripts.
</p>
<p>
    The Log Model stores your messages in a database table called <strong>logs</strong>. Create that table with the
    following SQL statement. If you completed the <a href="#setup">database setup</a> step above, this table already
    exists.
</p>
<pre><code class="language-text">CREATE TABLE logs
(
    event_type     varchar(45)                        NULL,
    event_message  text                               NULL,
    event_script   varchar(255)                       NULL,
    event_datetime datetime DEFAULT CURRENT_TIMESTAMP NULL
);
</code></pre>

<h3>Logging a Message</h3>
<p>First, load the Log Model in your Controller:</p>
<pre><code class="language-php">$this->log = $this->model('Log');</code></pre>
<p>Then add the following line wherever you want to record a message:</p>
<pre><code class="language-php">$this->log->addMessage($event_type, $event_script, $event_message);</code></pre>
<p>The <strong>addMessage()</strong> method takes these values:</p>
<ul>
    <li><strong>$event_type</strong> - any classification you choose, such as error, success, or warning.</li>
    <li><strong>$event_script</strong> - the name of the script (file) that sent the message.</li>
    <li><strong>$event_message</strong> - the message. A good format to use is ClassName::MethodName::message.</li>
</ul>

<h3>Logging to a Local File</h3>
<p>
    Local log files are useful when you are working on your own computer, because you can read them without access to
    the logs table in your database. To write a message to a local file, call the
    <strong>writeMessageToLocalLogFile()</strong> method:
</p>
<pre><code class="language-php">$this->log->writeMessageToLocalLogFile($event_type, $event_script, $event_message);</code></pre>
<p>It takes the same values as addMessage(), and works as follows:</p>
<ul>
    <li>It writes only when the <strong>ENVIRONMENT</strong> environment variable is set to “localhost” for PHP. The
        included docker-compose.yml does not pass this variable to the PHP container, so add
        <strong>ENVIRONMENT: localhost</strong> to the “environment” section of the “php” service, then run
        <strong>docker compose up -d</strong>.</li>
    <li>It writes to the <strong>logs/</strong> directory in the project root (/srv/app/logs/ in the Docker container),
        and creates the directory if it does not exist.</li>
    <li>It uses a separate file for each event type, such as logs/error.log.</li>
</ul>
<br>
<p>
    <strong>Note:</strong> addMessage() always writes to the database. When the ENVIRONMENT environment variable is set
    to “localhost”, as described above, it also writes the message to the local file. This is not the ENVIRONMENT
    constant in <strong>/public/index.php</strong>. Call writeMessageToLocalLogFile() directly when you want only the
    local file.
</p>

<h3>Example Log Records</h3>
<p>
    The panel below shows every record in your <strong>logs</strong> table. The sample records were added when you
    completed the <a href="#setup">database setup</a> step.
</p>
<pre><code class="language-text">
<?php
echo htmlspecialchars(print_r($logs, true));
?>
</code></pre>

<a id="api"></a>
<h2>API Interfaces</h2>
<p>Learn how to <a href="/docs/api">create an API interface</a>.</p>

<a id="language"></a>
<h2>Language Dictionaries</h2>
<p>Learn how to <a href="/docs/language">create a multi-language application</a>.</p>

<a id="redis"></a>
<h2>Using Redis, the In-Memory Cache</h2>
<p>
    Learn how to <a href="/docs/redis">use the Redis Model</a>. For more about Redis itself, see
    <a href="https://redis.io">https://redis.io</a>.
</p>

<a id="rabbitmq"></a>
<h2>Using RabbitMQ, the Message Broker</h2>
<p>
    Learn how to <a href="/docs/rabbitmq">use the RabbitMQ Model</a>. For more about RabbitMQ itself, see
    <a href="https://www.rabbitmq.com">https://www.rabbitmq.com</a>.
</p>

<a id="s3"></a>
<h2>Using the AWS S3 Object Storage Service</h2>
<p>Learn how to <a href="/docs/aws_s3">use the built-in AWS S3 Model</a>.</p>

<a id="bigquery"></a>
<h2>Using Google Cloud BigQuery</h2>
<p>Learn how to <a href="/docs/gcp_bigquery">use the built-in BigQuery Model</a>.</p>

<a id="geocoder"></a>
<h2>Geolocation and Address Verification</h2>
<p>Learn how to <a href="/docs/geocoder">use the built-in US Census Geocoder API</a>.</p>

<?php extend_view(['common/footer'], $data) ?>
<?php load_script(['prism', 'main']); ?>
</body>
</html>
