<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * BASE CONTROLLER
 * Every Controller in /app/controllers/ extends this class. It loads Models, Views, and Helpers.
 *
 * AI GUIDANCE
 * - Keep these methods protected. A public method here could be called from a URL on every Controller.
 * - This class has no constructor, so a Controller does not call parent::__construct().
 * - See /app/core/README.md for how the core files work together, and /app/controllers/README.md for how to write a
 *   Controller.
 */
class Controller
{
    /**
     * @param string $model Name of a Model in /app/models/, such as 'User'. It is case-sensitive.
     * @return object A new instance of the Model.
     *
     * Load specified Model. Throws a RuntimeException if the file does not exist.
     *
     * AI GUIDANCE: each call creates a new instance. Never take $model from a request.
     */
    protected function model(string $model): object
    {
        $modelFile = MODELS_PATH . $model . '.php';

        if (!file_exists($modelFile)) {
            throw new \RuntimeException("Model file not found: $modelFile");
        }

        require_once $modelFile;
        return new $model();
    }


    /**
     * @param string $view View file, relative to /app/views/, without the ".php" extension.
     * @param array $data Values for the View.
     * @return bool Always true.
     *
     * Load specified View. Throws a RuntimeException if the file does not exist.
     * The values of $data are available to the View as are the
     * index of each $data as its own variable.
     *
     * AI GUIDANCE: the keys "view", "viewFile", and "data" do not become variables, because this method uses those
     * names. Read them as $data['view']. Keep EXTR_SKIP, because without it a "viewFile" key could run another file.
     */
    protected function view(string $view, array $data = []): bool
    {
        $viewFile = VIEWS_PATH . $view . '.php';

        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View file not found: $viewFile");
        }

        // Extract data array to variables. EXTR_SKIP stops a key from replacing this method's own variables.
        extract($data, EXTR_SKIP);
        require_once $viewFile;
        return true;
    }


    /**
     * @param array $files Names of files in /app/helpers/, without the ".php" extension, such as ['view'].
     * @return void
     *
     * Load Helper files. Throws a RuntimeException if a file does not exist.
     */
    protected function load_helper(array $files = []): void
    {
        array_walk($files, function($file) {
            $helperFile = HELPERS_PATH . $file . '.php';
            if (file_exists($helperFile)) {
                require_once $helperFile;
            } else {
                throw new \RuntimeException("Helper file not found: $helperFile");
            }
        });
    }


    /**
     * @return never
     *
     * Display the "Page not found" View with status 404, and stop.
     * Use it when a URL is valid but its record does not exist, or when a page must not be available.
     */
    protected function notFound(): never
    {
        http_response_code(404);
        require VIEWS_PATH . 'errors/404.php';
        exit;
    }

}