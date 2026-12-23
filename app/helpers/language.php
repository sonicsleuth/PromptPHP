<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
 * Access to this helper requires loading it into a Controller within the __construct() like so:
 * $this->load_helper(['language']);
 *
 * AI GUIDANCE
 * - This file builds links. The translated words are in /app/languages/, and are used as LANG['Welcome'].
 * - See /app/helpers/README.md for the rules shared by every Helper.
 */

/**
 * @param string $url A path on this site that begins with "/", such as "/docs/language".
 * @return string
 * Add the current language to a link: "/docs" becomes "/fr/docs".
 *
 * AI GUIDANCE
 * - Begin $url with "/". If it is missing, it is added: "docs" becomes "/fr/docs".
 * - Full addresses, such as "https://example.com" or "mailto:name@example.com", and links to a place on the same page,
 *   such as "#top", are returned unchanged.
 * - Do not pass a link to a CSS, JavaScript, or image file, because those have no language.
 * - App.php sets $_COOKIE['language'] from the URL on every request, before the Controller runs, so the value matches
 *   the current page. A URL without a language uses the default language, not the visitor's last choice.
 */
function language_url(string $url): string
{
    // Leave full addresses (https:, mailto:, //example.com) and links on the same page (#top) unchanged.
    if (preg_match('~^([a-z][a-z0-9+.-]*:|//|#)~i', $url)) {
        return $url;
    }

    $url = '/' . ltrim($url, '/');

    return isset($_COOKIE['language']) ? '/' . $_COOKIE['language'] . $url : $url;
}