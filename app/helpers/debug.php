<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/**
 * Access to this helper requires loading it into a Controller within the __construct() like so:
 * $this->load_helper(['debug']);
 *
 * AI GUIDANCE
 * - For local debugging only. Remove every dd() call before you finish a task.
 * - See /app/helpers/README.md for the rules shared by every Helper.
 */

/**
 * @param mixed $data The value to display.
 * @param bool $exit Stop the script after displaying the value. Pass false to continue.
 * @return void
 * Display a value for debugging ("dump and die"). The output is escaped, so it is safe to display HTML.
 *
 * AI GUIDANCE
 * - null, true, false, and an empty string display as NULL, true, false, and ''. Other values display without their
 *   data type, so the number 5 and the text "5" look the same. Use var_dump() to tell them apart.
 * - dd($data) ends the request, so no code after it runs. Use dd($data, false) to continue.
 */
function dd(mixed $data, bool $exit = true): void
{
    // print_r() displays nothing for null, false, and an empty string, so use var_export() for those.
    $output = $data === null || is_bool($data) || $data === '' ? var_export($data, true) : print_r($data, true);

    echo '<pre>', htmlspecialchars($output, ENT_QUOTES, 'UTF-8'), '</pre>';
    if ($exit) {
        exit();
    }
}