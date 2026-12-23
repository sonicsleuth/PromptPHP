<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/**
 * Access to this helper requires loading it into a Controller within the __construct() like so:
 * $this->load_helper(['globals']);
 *
 * AI GUIDANCE
 * - Put constants and small functions here that several Controllers or Views need. The two below are only examples.
 * - Do not put database queries here (use a Model), or passwords and API keys (use environment variables and
 *   /app/config/).
 * - Names here are global. Before you add one, check that no other Helper, constant, or PHP function has the same name.
 * - See /app/helpers/README.md for the rules shared by every Helper.
 */

// Global constants for this application.
// Once this Helper is loaded, use a constant by its name in any Controller, Model, or View: echo SOME_CONSTANT;
define("SOME_CONSTANT","Some Value");

// EXAMPLE - Returning Arrays to Controllers
// In your Controller, call your global function
// and store the array it returns, for example:
// $myList = getMyList();
function getMyList(): array
{
    return [
        'one' => 1,
        'two' => 2,
        'three' => 3
    ];
}