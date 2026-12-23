<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * HOME CONTROLLER
 * The default Controller, set in /app/config/config.php. It loads for http://localhost.
 *
 * AI GUIDANCE
 * - phpinfo() displays passwords and keys from the environment. It works only when the ENVIRONMENT constant in
 *   /public/index.php is "development". Keep that check.
 * - See /app/controllers/README.md for the rules shared by every Controller.
 */
class Home extends Controller
{
    public function __construct()
    {
        $this->load_helper(['view']);
    }

    public function index(string $param1 = '', string $param2 = ''): void
    {
        $this->view('home');
    }

    public function phpinfo(): void
    {
        // This page is for local development only.
        if (ENVIRONMENT !== 'development') {
            $this->notFound();
        }

        phpinfo();
    }

}