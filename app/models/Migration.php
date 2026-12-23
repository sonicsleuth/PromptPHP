<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * The Migration Model contains all the methods for setting up a new MySQL database for use with this MVC package.
 *
 * To access the MySQL database container run the following command in your terminal: enter "password" at prompt.
 * docker exec -it prompt-mysql-container mysql -u root -p
 *
 * AI GUIDANCE
 * - Purpose: creates, fills, and drops the sample "users", "logs", and "sessions" tables. The Setup Controller
 *   (/app/controllers/Setup.php) calls it from /setup/migrateUp and /setup/migrateDown.
 * - WARNING: both routes delete data. migrateUp drops and recreates every table. Do not call either one, or any
 *   drop method, on a database whose data matters unless the user asked for it.
 * - The create and drop methods return true when they succeed, and false on an SQL error, without an exception.
 *   Dropping a table that does not exist also returns true. To check the whole setup, use isSetupComplete().
 * - This is not a versioned migration system. It keeps no history, and "CREATE TABLE IF NOT EXISTS" does not change
 *   a table that already exists.
 * - To add a table:
 *     1. Add create, populate (optional), and drop methods here, following the ones below.
 *     2. Call them in Setup::migrateUp().
 *     3. Add the table to dropAllTables() and isSetupComplete().
 *     4. Add the table to /app/views/docs/setup.php and /app/views/docs/README.md.
 * - Table names are plural and lowercase (users). The Model for a table is singular (User).
 * - See /app/models/README.md for the rules shared by every Model.
 */

class Migration extends Model
{
    /* Users table ********************************************************/
    /**
     * @return mixed
     * Create the "users" table. See the note on return values at the top of this file.
     */
    public function createUserTable(): mixed
    {
        $sql = [
            "CREATE TABLE IF NOT EXISTS users (",
            "id INT AUTO_INCREMENT PRIMARY KEY,",
            "username VARCHAR(255) NOT NULL,",
            "password VARCHAR(255) NOT NULL,",
            "role VARCHAR(50) NOT NULL",
            ");"
        ];

        $sql_statement = implode(" ", $sql);

        return $this->run($sql_statement);
    }

    /**
     * @return mixed
     * Add the sample users. Returns the first new ID, or false on an SQL error.
     *
     * AI GUIDANCE: store passwords this way for real users too, and check them with password_verify(). The sample
     * passwords are public, because they are written here, so never use these accounts in a real application.
     */
    public function populateUserTable(): mixed
    {
        $sql = [
            "INSERT INTO users (username, password, role)",
            "VALUES",
            "('john_doe', :password1, 'admin'),",
            "('jane_smith', :password2, 'user'),",
            "('bob_jones', :password3, 'user');"
        ];

        $sql_statement = implode(" ", $sql);

        // Store only the hash of a password, never the password itself.
        $bind = [
            ':password1' => password_hash('password123', PASSWORD_DEFAULT),
            ':password2' => password_hash('pass456', PASSWORD_DEFAULT),
            ':password3' => password_hash('qwerty789', PASSWORD_DEFAULT),
        ];

        return $this->run($sql_statement, $bind);
    }

    /**
     * @return mixed
     * Delete the "users" table and all of its records.
     */
    public function dropUserTable(): mixed
    {
        return $this->run("DROP TABLE IF EXISTS users");
    }

    /* Logs table ********************************************************/

    /**
     * @return mixed
     * Create the "logs" table, which the Log Model uses. Keep it the same as the SQL in Log.php.
     */
    public function createLogsTable(): mixed
    {
        $sql = [
            "CREATE TABLE IF NOT EXISTS logs (",
            "event_type     varchar(45) NULL,",
            "event_message  text NULL,",
            "event_script   varchar(255) NULL,",
            "event_datetime datetime DEFAULT CURRENT_TIMESTAMP NULL",
            ");"
        ];

        $sql_statement = implode(" ", $sql);

        return $this->run($sql_statement);
    }

    /**
     * @return mixed
     * Add the sample log records. Returns "0" when it succeeds, because the table has no auto-increment
     * column, or false on an SQL error. Compare the result with === false.
     */
    public function populateLogsTable(): mixed
    {
        $sql = [
            "INSERT INTO logs (event_type, event_script, event_message)",
            "VALUES",
            "('error', 'MyController.php', 'MyController::get - Failed to get records.'),",
            "('success', 'MyController.php', 'MyController::set - Successful operation.'),",
            "('warning', 'MyController.php', 'MyController::update - Process took 2000ms.');"
        ];

        $sql_statement = implode(" ", $sql);

        return $this->run($sql_statement);
    }

    /**
     * @return mixed
     * Delete the "logs" table and all of its records.
     */
    public function dropLogsTable(): mixed
    {
        return $this->run("DROP TABLE IF EXISTS logs");
    }

    /* Sessions table ********************************************************/

    /**
     * @return mixed
     * Create the "sessions" table, which the Session Model uses. Keep it the same as the SQL in Session.php.
     */
    public function createSessionsTable(): mixed
    {
        $sql = [
            "CREATE TABLE IF NOT EXISTS sessions (",
            "session_id CHAR(32) NOT NULL,",
            "session_data MEDIUMTEXT NOT NULL,",
            "session_lastaccesstime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,",
            "PRIMARY KEY (session_id)",
            ");"
        ];

        $sql_statement = implode(" ", $sql);

        return $this->run($sql_statement);
    }

    /**
     * @return mixed
     * Delete the "sessions" table and all of its records. This signs out every user of the Session Model.
     */
    public function dropSessionsTable(): mixed
    {
        return $this->run("DROP TABLE IF EXISTS sessions");
    }

    /* Clear Database ********************************************************/

    /**
     * @return bool
     * Drop all tables. Returns true if every table was dropped or did not exist.
     */
    public function dropAllTables(): bool
    {
        // Drop every table before checking the results, so that one failure does not stop the others.
        $results = [
            $this->dropUserTable(),
            $this->dropLogsTable(),
            $this->dropSessionsTable(),
        ];

        return !in_array(false, $results, true);
    }

    /* Verify Database ********************************************************/

    /**
     * @return bool
     * Check that every table exists and that the sample users and logs were added.
     */
    public function isSetupComplete(): bool
    {
        $users = $this->select('users');
        $logs = $this->select('logs');
        $sessions = $this->select('sessions');

        // select() returns false when a table does not exist, and an empty array when it has no records.
        return !empty($users) && !empty($logs) && $sessions !== false;
    }

}