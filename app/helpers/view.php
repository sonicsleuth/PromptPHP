<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
 * Access to this helper requires loading it into a Controller within the __construct() like so:
 * $this->load_helper(['view']);
 *
 * AI GUIDANCE
 * - Every Controller that loads a page needs this Helper, because the Views call the functions below.
 * - The Views of this framework depend on these functions. Do not rename them or change their arguments.
 * - See /app/helpers/README.md for the rules shared by every Helper.
 */

/**
 * @param array $paths View files, relative to /app/views/, without the ".php" extension.
 * @param array $data Values for the View files. Required, so pass [] if there are none.
 * @return void
 *
 * Extends the View by loading other View files, such as the header and footer, in the order given.
 *
 * AI GUIDANCE
 * - Example: extend_view(['common/header'], $data);
 * - Each key of $data becomes a variable in the View file. The keys "paths", "path", "fullPath", and "data" are
 *   the exception, because this function uses those names. Read them as $data['path'].
 * - Never take $paths from a request, because the files are run as PHP.
 * - A file that does not exist causes a PHP warning, and the page continues without it.
 * - Values are not escaped. Use htmlspecialchars() in the View when you display text that came from a user.
 */
function extend_view(array $paths, array $data): void
{
    // Extract data array to variables. EXTR_SKIP stops a key from replacing this function's own variables.
    extract($data, EXTR_SKIP);

    foreach ($paths as $path) {
        $fullPath = VIEWS_PATH . $path . '.php';
        if (file_exists($fullPath)) {
            include $fullPath;
        } else {
            trigger_error("View file not found: $fullPath", E_USER_WARNING);
        }
    }
}


/**
 * @param array $paths JavaScript files, relative to /public/js/, without the ".js" extension.
 * @return void
 *
 * Loads JavaScript files, in the order given. Call it at the end of the page, just before </body>.
 *
 * AI GUIDANCE
 * - Example: load_script(['prism', 'main']); loads /public/js/prism.js and /public/js/main.js.
 * - It works only for files in /public/js/. For a script on another site, write the <script> tag in the View.
 * - It does not check that the file exists, so check the name.
 */
function load_script(array $paths): void
{
    foreach ($paths as $path) {
        $scriptPath = htmlspecialchars(WEB_ROOT . 'js/' . $path . '.js', ENT_QUOTES, 'UTF-8');
        echo "<script src=\"$scriptPath\"></script>\r\n";
    }
}


/**
 * @param array $paths CSS files, relative to /public/css/, without the ".css" extension.
 * @return void
 *
 * Loads CSS files, in the order given. Call it inside <head>. Later files override earlier ones.
 *
 * AI GUIDANCE
 * - Example: load_style(['reset', 'main']); loads /public/css/reset.css and /public/css/main.css.
 * - It works only for files in /public/css/. For a style sheet on another site, write the <link> tag in the View.
 * - It does not check that the file exists, so check the name.
 */
function load_style(array $paths): void
{
    foreach ($paths as $path) {
        $stylePath = htmlspecialchars(WEB_ROOT . 'css/' . $path . '.css', ENT_QUOTES, 'UTF-8');
        echo "<link rel=\"stylesheet\" href=\"$stylePath\" type=\"text/css\" />\r\n";
    }
}
