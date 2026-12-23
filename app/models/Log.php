<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/*
 * LOG MODEL
 * This model allows you to store your script logs in a MySQL database (the default model).
 * This model also writes those logs to local files when the ENVIRONMENT environment variable is "localhost" for PHP.
 *
 * This model requires the following table set up in your MySQL database:
 * CREATE TABLE logs
 * (
 *     event_type     varchar(45)                        NULL,
 *     event_message  text                               NULL,
 *     event_script   varchar(255)                       NULL,
 *     event_datetime datetime DEFAULT CURRENT_TIMESTAMP NULL
 * )
 *
 * AI GUIDANCE
 * - Load it in a Controller with $this->model('Log'), then call addMessage().
 * - Migration::createLogsTable() creates the same table. If you change a column, change it there, in the SQL above,
 *   and in the documentation (/README.md and /app/views/docs/index.php).
 * - The ENVIRONMENT environment variable controls local files, for both methods. It is not the ENVIRONMENT constant in
 *   /public/index.php. With the default settings, addMessage() writes only to the database.
 * - Never log passwords, tokens, session IDs, or other secrets.
 * - See /app/models/README.md for the rules shared by every Model.
 */

class Log extends Model
{
    /**
     * @return array|bool
     * Get all log records.
     *
     * AI GUIDANCE
     * - Returns false on an SQL error, such as a missing table, and an empty array when there are no records.
     * - Returns the whole table, in no guaranteed order. For a large table, add a method that uses
     *   selectExtended() with ORDER BY event_datetime DESC and a LIMIT.
     * - Escape the values with htmlspecialchars() before you display them.
     */
    public function getLogs(): array|bool
    {
        return $this->select("logs");
    }

    /**
     * @param string $event_type
     * @param string $event_script
     * @param string $event_message
     * @return bool
     * Add a Log Message to the database.
     *
     *  How to use within a Controller:
     *  $event_type = 'error'; - this can be any custom classification, like error, success, warning, etc.
     *  $event_script = __FILE__;
     *  $event_message = 'Users::report::User not found'; - A good format is... ClassName::MethodName::message
     *  $this->log->addMessage($event_type, $event_script, $event_message);
     *
     * AI GUIDANCE
     * - The argument order is type, script, message. All three are strings, so PHP does not catch a wrong order.
     * - Returns false, without an exception, if the record was not saved. Check the result when the log matters.
     * - The column limits are 45 characters for the type, 255 for the script, and 64 KB for the message. With MySQL's
     *   default settings, a longer value is rejected and the record is not saved.
     * - A local file that cannot be written does not change the result, because the database record was saved. The
     *   problem goes to the PHP error log instead.
     * - The type and the script are changed to lowercase before they are saved.
     */
    public function addMessage(string $event_type = "unspecified", string $event_script = "unspecified", string $event_message = ""): bool
    {
        // Trim every value, and store the type and script in lowercase.
        $event_type = strtolower(trim($event_type));
        $event_script = strtolower(trim($event_script));
        $event_message = trim($event_message);

        $data = [
            'event_type' => $event_type,
            'event_script' => $event_script,
            'event_message' => $event_message
        ];

        // insert() returns the last insert ID, which is "0" because the logs table has no
        // auto-increment column. Only a strict false means that the insert failed.
        if ($this->insert('logs', $data) === false) {
            return false;
        }

        // Also write the message to a local log file. This does nothing unless the environment is "localhost".
        try {
            $this->writeMessageToLocalLogFile($event_type, $event_script, $event_message);
        } catch (\RuntimeException $e) {
            // The database record is saved, so a file problem must not stop the page.
            error_log('Log Model: ' . $e->getMessage());
        }

        return true;
    }


    /**
     * @param string $event_type
     * @param string $event_script
     * @param string $event_message
     * @return bool
     * Write a message to a local file when the ENVIRONMENT environment variable is "localhost" for PHP.
     *
     * AI GUIDANCE
     * - Returns true if the message was written, and false if the environment is not "localhost".
     * - The included docker-compose.yml does not pass ENVIRONMENT to the PHP container. See "Logging to a Local File"
     *   in /README.md for how to add it.
     * - Unlike addMessage(), this method throws a RuntimeException if the directory or file cannot be written.
     * - $event_type becomes the file name, for example logs/error.log. Any character other than a-z, 0-9, "-", and "_"
     *   is replaced with "_", so that the file always stays in the logs directory. Keep this check.
     * - Line breaks in the message are written unchanged, so remove them from any text that came from a user.
     */
    public function writeMessageToLocalLogFile(string $event_type = 'unspecified', string $event_script = 'unspecified', string $event_message = ''): bool
    {
        // Clean up input data
        $event_type = strtolower(trim($event_type));
        $event_script = strtolower(trim($event_script));
        $event_message = trim($event_message);

        // Write only when the environment variable is "localhost".
        if (strtolower($_ENV['ENVIRONMENT'] ?? '') === 'localhost') {

            // Define log directory and check for existence
            $log_directory = '/srv/app/logs/';
            if (!is_dir($log_directory)) {
                if (!mkdir($log_directory, 0777, true) && !is_dir($log_directory)) {
                    throw new \RuntimeException(sprintf('Directory "%s" was not created', $log_directory));
                }
            }

            // Build the log file path. Allow only safe characters, so that the file stays in the log directory.
            $file_name = preg_replace('/[^a-z0-9_-]+/', '_', $event_type);
            $log_file = $log_directory . ($file_name !== '' ? $file_name : 'unspecified') . '.log';

            // Format the log record with timestamp and event details
            $record = sprintf(
                "\r\n%s\t%s\t%s\t%s",
                date('Y/m/d h:i:s'),
                $event_type,
                $event_script,
                $event_message
            );

            // Write log to file, appending it with locking mechanism
            if (file_put_contents($log_file, $record, FILE_APPEND | LOCK_EX) === false) {
                throw new \RuntimeException(sprintf('Unable to write to log file "%s"', $log_file));
            }

            return true;
        }

        return false;
    }
}
