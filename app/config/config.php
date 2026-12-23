<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');
/*
* Core framework settings
* This config file is loaded in: public/index.php // Build front-loader
*/

/*
* --------------------------------------------------------------------------
* URI PROTOCOL
* --------------------------------------------------------------------------
* This item determines which server global should be used to retrieve the
* URI string.  The default setting of 'AUTO' works for most servers.
* If your links do not seem to work, try one of the other delicious flavors:
*
* 'DEFAULT'			Used the $_GET['url']
* 'PATH_INFO'		Uses the $_SERVER['PATH_INFO']
* 'QUERY_STRING'	Uses the $_SERVER['QUERY_STRING']
* 'REQUEST_URI'		Uses the $_SERVER['REQUEST_URI']
*/
$config['uri_protocol'] = 'DEFAULT';

/*
* --------------------------------------------------------------------------
* Default Controller Sub-directory Filepath Case
* --------------------------------------------------------------------------
* Depending on your server setup, you may need to specify if directory paths 
* are case-sensitive.
* Options Are: lowercase, firstlettercap
*/
$config['default_controller_path_case'] = 'lowercase';

/*
* --------------------------------------------------------------------------
* Default Controller
* --------------------------------------------------------------------------
* Sets the default Controller to call when no controller is found in the URL.
*/
$config['default_controller'] = 'Home';

/*
* --------------------------------------------------------------------------
* Default Method
* --------------------------------------------------------------------------
* Sets the default Method to call when no Method is found in the URL.
*/
$config['default_method'] = 'index';

/*
* --------------------------------------------------------------------------
* Default Language
* --------------------------------------------------------------------------
* Sets the default Language when no language is found in the URL.
* Example: http://domain.com/en/user/1
* Available languages must be set in the $config['available_languages'] list.
*/
$config['default_language'] = 'en';

/*
* --------------------------------------------------------------------------
* Available Languages
* --------------------------------------------------------------------------
* Sets a list of available language translator files located here: /app/language/en_lang.php
* There must be a language file for each language specified in $config['available_languages']
*/
$config['available_languages'] = ['en', 'fr', 'es'];
