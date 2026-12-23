<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * APP (FRONT-LOADER)
 * Handles every request. /public/index.php creates it once, and the constructor does all the work:
 *   1. Splits the URL into segments, after applying the custom routes in /app/config/routes.php.
 *   2. Loads the language dictionary (LANG).
 *   3. Finds the Controller file under /app/controllers/, including its sub-directories.
 *   4. Calls the Controller's method, and passes the remaining URL segments to it as strings.
 *
 * AI GUIDANCE
 * - Every page depends on this file. To change which URL loads which page, add a route or a Controller instead.
 * - If you must change it, test at least: /, /docs, /docs/session, /fr/docs/language, /api/ApiTemplate/read, a custom
 *   route, and an address that does not exist (/xx/docs must return status 404).
 * - Every public method of a Controller can be called from a URL. Private and protected methods cannot.
 * - If no Controller matches the URL, the "Page not found" View (/app/views/errors/404.php) loads. If no method matches,
 *   the default method (index) loads, and the unmatched segment is passed to it as a parameter.
 * - SECURITY: segments come from the visitor, and are not cleaned. Keep the character check in the Controller search, the
 *   check that the class extends Controller, and isPublicMethod(). Without them, a URL such as ?url=../models/Log/run
 *   can load a Model and run SQL.
 * - See /app/core/README.md for how the core files work together.
 */
class App
{
    protected $url = [];
    protected $url_string = '';
    protected $controller_endpoint = '';
    protected $controller = '';
    protected $method_index = 1;
    protected $method = '';
    protected $params = [];
    protected $route = [];
    protected $default_language = '';
    protected $available_languages = [];

    public function __construct($config = [], $route = [])
    {
        /*
         * Set the default Controller and Method to call when they are not specified in the URL.
         */
        $this->controller = $config['default_controller'];
        $this->method = $config['default_method'];

        /*
         * Set the default language and available languages that can be specified in the URL.
         * Example: http://domain.com/en/user/1 (Where "en" is specifying English).
         */
        $this->default_language = $config['default_language'];
        $this->available_languages = $config['available_languages'];

        /*
         * Parse the URL having the format of /controller/method/param1/param2 into an array.
         * Remove the Controller and Method indexes from the array  after we obtain them
         * so that only the parameters remain for us to pass on to the defined method.
         *
         * The controller file name and Class name must use a CamelCase format like: Products, MyProducts
         * However, when calling these controllers from the URL use lowercase with hyphens.
         * Examples:
         * Calling: /my-products/list results in calling the Controller 'MyProducts' and the method 'list'.
         * Calling: /admin/top-sales/list results in calling the Controller 'TopSales' and the method 'list' from the sub-directory '/Admin/'.
         *
         * Controllers may also be nested in unlimited sub-directories allowing for the reuse of Controller names:
         * Examples:
         * Get Basic User: /user/get/1 (/controller/method/param1)
         * Get Admin User: /admin/user/get/1 (/directory/controller/method/param1)
         *
         * You may exclude adding the "index" method to the URL as this is set by default.
         * It will affect the parameters that follow in the URL.
         * Examples:
         * /sales-report/index/january is the equivalent to /sales-report/january
         * Which loads the SalesReport controller and calls the "index" method passing to it "january".
         *
         */
        $this->url = $this->parseUrl($route, $config);

        // Determine the language segment from the URL, or use an empty string if not available.
        $first_url_segment = $this->url[0] ?? '';

        // Check if the URL segment matches an available language.
        $language = in_array($first_url_segment, $config['available_languages']) ? strtolower($first_url_segment) : strtolower($this->default_language);

        // Check if the URL begins with the language segment, so that it can be removed from the URL below.
        $has_language_segment = $language === strtolower($first_url_segment);

        // Set the language file path.
        $language_file = LANGUAGE_PATH . $language . '_lang.php';

        // Use the default language if an available language has no language file.
        if (!file_exists($language_file)) {
            error_log("Language file not found: $language_file. Using the default language instead.");
            $language = strtolower($this->default_language);
            $language_file = LANGUAGE_PATH . $language . '_lang.php';
        }

        // Load the language file if it exists.
        if (file_exists($language_file) && (!defined('LANG') || $language !== strtolower($this->default_language))) {
            require_once($language_file);
            setcookie("language", $language, time() + (60 * 60 * 24 * 30), "/");

            // Make the new language available to language_url() during this request.
            $_COOKIE["language"] = $language;

            // Remove the language segment from the URL array if it was part of the URL.
            if ($has_language_segment) {
                unset($this->url[0]);
            }
        }


        // Initialize the controller endpoint and set a flag for existence.
        $controller_exists = false;

        // With no Controller in the URL, use the default Controller.
        if (empty($this->url)) {
            $this->controller_endpoint = $this->controller;
            $controller_exists = true;
        }

        // Walk down the URL assuming the previous index may be a directory under Controllers.
        foreach ($this->url as $key => $value) {
            // Allow only letters, numbers, hyphens, and underscores. Any other character, such as the dots in "..",
            // could point to a file outside the Controllers directory.
            if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $value)) {
                break;
            }

            // Convert the value to CamelCase and append to the controller endpoint.
            $this->controller_endpoint .= $this->dashesToCamelCase($value);

            // Check if the controller file exists.
            $controller_path = CONTROLLERS_PATH . $this->controller_endpoint . '.php';
            if (file_exists($controller_path)) {
                $this->controller = $this->dashesToCamelCase($value);
                $this->method_index = $key + 1;
                unset($this->url[$key]);
                $controller_exists = true;
                break;
            }

            // Handle default controller path case sensitivity.
            switch ($config['default_controller_path_case']) {
                case 'lowercase':
                    $this->controller_endpoint = strtolower($this->controller_endpoint);
                    break;
                case 'firstlettercap':
                    $this->controller_endpoint = ucfirst($this->controller_endpoint);
                    break;
            }

            unset($this->url[$key]);
            $this->controller_endpoint .= '/';
        }

        if (!$controller_exists) {
            $this->showErrorPage(404);
            return;
        }

        require_once CONTROLLERS_PATH . $this->controller_endpoint . '.php';

        // Run only classes that extend the base Controller.
        if (!is_subclass_of($this->controller, 'Controller')) {
            $this->showErrorPage(404);
            return;
        }

        try {
            $this->controller = new $this->controller;

            // Set Method or use default.
            if (isset($this->url[$this->method_index]) && $this->isPublicMethod($this->url[$this->method_index])) {
                $this->method = $this->url[$this->method_index];
                unset($this->url[$this->method_index]);
            }

            // Rebase Parameters or set empty array.
            $this->params = $this->url ? array_values($this->url) : [];

            // The URL must have a value for every required parameter, and the default method must exist.
            if (!$this->isPublicMethod($this->method) || !$this->hasValidParams()) {
                $this->showErrorPage(404);
                return;
            }

            // Send Parameters to the Method of the Controller.
            call_user_func_array([$this->controller, $this->method], $this->params);
        } catch (DatabaseConnectionException $e) {
            // The base Model has already logged the details. Do not show them to the visitor.
            $this->showErrorPage(500);
        }
    }

    /**
     * @param string $method
     * @return bool
     *
     * Checks that a method of the Controller may be called from a URL. It must be public. Private and protected
     * methods, and PHP's own methods such as __construct(), may not be called.
     */
    protected function isPublicMethod(string $method): bool
    {
        return preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/D', $method) === 1 && is_callable([$this->controller, $method]);
    }


    /**
     * @return bool
     *
     * Checks that the URL has a value for each required parameter of the method, and that values for number
     * parameters are numbers. Without this check, such a URL would stop with a fatal error.
     */
    protected function hasValidParams(): bool
    {
        // A Controller can handle unknown methods with __call(), which has no parameters to check.
        if (!method_exists($this->controller, $this->method)) {
            return true;
        }

        $method = new ReflectionMethod($this->controller, $this->method);

        if (count($this->params) < $method->getNumberOfRequiredParameters()) {
            return false;
        }

        foreach ($method->getParameters() as $index => $parameter) {
            if (!isset($this->params[$index]) || !$parameter->getType() instanceof ReflectionNamedType) {
                continue;
            }

            $type = $parameter->getType()->getName();
            $value = $this->params[$index];

            if (($type === 'int' && filter_var($value, FILTER_VALIDATE_INT) === false)
                || ($type === 'float' && !is_numeric($value))) {
                return false;
            }
        }

        return true;
    }


    /**
     * @param int $status
     * @return void
     *
     * Displays the View /app/views/errors/<status>.php with that HTTP status code.
     */
    protected function showErrorPage(int $status): void
    {
        http_response_code($status);
        require VIEWS_PATH . 'errors/' . $status . '.php';
    }


    /**
     * @param $string
     * @param bool $capitalizeFirstCharacter
     * @return mixed|string
     *
     * Converts hyphenated-strings to CamelCase
     * If the second parameter is 'true' (default) - "camel-case" returns "CamelCase"
     * If the second parameter is 'false' - "camel-case" returns "camelCase"
     */
    protected function dashesToCamelCase($string, $capitalizeFirstCharacter = true): string
    {
        $str = str_replace('-', '', ucwords($string, '-'));

        if (!$capitalizeFirstCharacter) {
            $str = lcfirst($str);
        }

        return $str;
    }


    /**
     * @param $url
     * @param $route
     * @return mixed
     *
     * Remaps the $url string provided when a RegEx pattern from $routes is matched,
     * otherwise, return $url unchanged.
     */
    protected function remapUrl($url, $route): string
    {
        foreach ($route as $pattern => $replacement) {
            $pattern = sprintf('/%s/i', str_replace([':any', ':num', '/'], ['(.+)', '(\d+)', '\/'], $pattern));
            $route_url = preg_replace($pattern, "/$replacement/", $url);

            if ($route_url !== $url && $route_url !== null) {
                return $route_url;
            }
        }

        return $url;
    }


    /**
     * @param array $route
     * @param array $config
     * @return array
     *
     * Returns an array containing all parts of the active URL using the method specified in $config.
     * Also, performs URL remapping as needed.
     */
    protected function parseUrl(array $route, array $config = []): array
    {
        if (!isset($config['uri_protocol'])) {
            die('The URI PROTOCOL configuration is not set.');
        }

        $url = '';

        switch ($config['uri_protocol']) {
            case 'PATH_INFO':
                $url = $_SERVER['PATH_INFO'] ?? '';
                break;
            case 'QUERY_STRING':
                // The path is the first value in the query string: index.php?url=docs/redis
                parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
                $url = reset($query);
                break;
            case 'REQUEST_URI':
                // Leave out the query string, and decode characters such as %20.
                $url = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '')[0]);
                break;
            default:
                $url = $_GET['url'] ?? '';
                break;
        }

        // A visitor can send an array (?url[]=x) instead of text.
        if (!is_string($url)) {
            return [];
        }

        $url = trim($url, '/');

        if ($url === '') {
            return [];
        }

        $this->url_string = $this->remapUrl($url, $route);

        // Leave out empty segments, such as those from the slashes that remapUrl() adds.
        return array_values(array_filter(explode('/', $this->url_string), fn($segment) => $segment !== ''));
    }
}