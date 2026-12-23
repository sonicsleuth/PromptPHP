<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * This Controller is used to set up the MySQL database for use with the documentation.
 *
 * You run the default index method of this Controller after building your local Docker Container,
 * or to reset the database as a start-over.
 *
 *  To access the MySQL database container run the following command in your terminal: enter "password" at prompt.
 *  docker exec -it prompt-mysql-container mysql -u root -p
 *
 * AI GUIDANCE
 * - WARNING: migrateUp() and migrateDown() delete the users, logs, and sessions tables. They run as soon as their URL is
 *   opened, without a login or a confirmation. Do not open them unless the user asked for it.
 * - phpinfo() displays passwords and keys from the environment.
 * - The constructor makes every page here return "Page not found", unless the ENVIRONMENT constant in /public/index.php is
 *   "development". Keep that check. It is not a login, so set ENVIRONMENT to "production" on a public site.
 * - To add a table, follow the steps at the top of /app/models/Migration.php.
 * - See /app/controllers/README.md for the rules shared by every Controller.
 */

class Setup extends Controller
{
    public function __construct()
    {
        // This page is for local development only.
        if (ENVIRONMENT !== 'development') {
            $this->notFound();
        }

        $this->load_helper(['debug']);
        $this->load_helper(['view']);
    }

    /**
     * @return void
     * Documentation for setting up the database.
     *
     */
    public function index(): void
    {
        $this->view('docs/setup');
    }

    /**
     * @return void
     * Migrate all tables into the database for demo and documentation use.
     */
    public function migrateUp(): void
    {
        // Load the Model here and not in the constructor, so that /setup opens even when the database is not available.
        $migrationModel = $this->model('Migration');

        // Install Users
        $migrationModel->dropUserTable();
        $migrationModel->createUserTable();
        $migrationModel->populateUserTable();

        // Install Logs
        $migrationModel->dropLogsTable();
        $migrationModel->createLogsTable();
        $migrationModel->populateLogsTable();

        // Install Sessions
        $migrationModel->dropSessionsTable();
        $migrationModel->createSessionsTable();

        // Check the database itself, because the methods above do not stop on SQL errors.
        $status = $migrationModel->isSetupComplete()
            ? "success"
            : "failed. One or more tables could not be set up.";

        $_SESSION['migration_status'] = $status;
        $_SESSION['mvc_status'] = $status;

        $data = [
            "status" => $status,
        ];

        $this->view('docs/setup', $data);
    }

    /**
     * @return void
     * Drop all the demo and documentation tables from the database.
     */
    public function migrateDown(): void
    {
        $status = $this->model('Migration')->dropAllTables()
            ? "all tables deleted"
            : "failed. One or more tables could not be deleted.";

        $data = [
            "status" => $status,
        ];

        $this->view('docs/setup', $data);
    }

    /**
     * @return void
     * Run /setup/phpinfo in a browser to view all PHP settings.
     */
    public function phpinfo(): void
    {
        phpinfo();
    }

}
