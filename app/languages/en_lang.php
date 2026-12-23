<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * ENGLISH DICTIONARY
 * App.php loads this file when the first URL segment is "en", or when the URL has no language.
 *
 * AI GUIDANCE
 * - This is the default language, and the reference for the other files. Add a new term here first.
 * - Every dictionary file must have exactly the same keys, in the same order. A missing key causes a PHP warning.
 * - Each key is the English term. Keys are case-sensitive, and are used in Views as LANG['Welcome'].
 * - Save the file as UTF-8, and write accented letters directly (é, not &eacute;).
 * - See /app/languages/README.md for how to add a term or a language.
 */
define('LANG', [
    'Welcome' => 'Welcome',
    'Hello' => 'Hello',
    'Subscribe' => 'Subscribe',
]);