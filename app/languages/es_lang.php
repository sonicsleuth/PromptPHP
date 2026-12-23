<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * SPANISH DICTIONARY
 * App.php loads this file when the first URL segment is "es".
 *
 * AI GUIDANCE
 * - Copy new keys from en_lang.php, and translate only the values. Use natural Spanish, not word-for-word translation.
 * - Every dictionary file must have exactly the same keys, in the same order. A missing key causes a PHP warning.
 * - Each key is the English term. Keys are case-sensitive, and are used in Views as LANG['Welcome'].
 * - Save the file as UTF-8, and write accented letters directly (é, not &eacute;).
 * - See /app/languages/README.md for how to add a term or a language.
 */
define('LANG', [
    'Welcome' => 'Bienvenido',
    'Hello' => 'Hola',
    'Subscribe' => 'Suscribirse',
]);