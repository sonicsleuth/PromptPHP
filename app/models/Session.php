<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/*
    Database Sessions (Updated for use with PHP v8+)

    Requirements:
    Create the following mysql table in your database if you are
    implementing this Session Model.

    CREATE TABLE sessions (
        session_id CHAR(32) NOT NULL,
        session_data MEDIUMTEXT NOT NULL,
        session_lastaccesstime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (session_id)
    );

    Proceed to set and retrieve values by key from $_SESSION
	$_SESSION['my_key'] = 'some value';
	$my_value = $_SESSION['my_key'];

	To Destroy the session during logout, empty your $_SESSION within a Controller.
	$_SESSION = [];

    AI GUIDANCE
    - Load it with $this->model('Session') before you use $_SESSION and before any output is sent, because it sends
      a cookie. Loading it starts the session, so never call session_start() yourself.
    - Load it once per request. A second load tries to start the session again and causes PHP warnings.
    - PHP calls open(), read(), write(), close(), destroy(), and gc(). Do not call them from a Controller. Use
      $_SESSION, session_regenerate_id(true), and session_destroy() instead.
    - After a successful login, call session_regenerate_id(true), so that a session ID known before the login
      cannot be used after it.
    - read() must not decode HTML entities (run()'s $entity_decode argument). It changes the length of the saved data,
      and PHP then discards the whole session.
    - Keep session data small, because all of it is read and written on every request. The column holds up to 16 MB.
    - The base Model writes database errors to the PHP error log, and the page continues with a session that is not saved. If $_SESSION
      does not persist, check that log, and check that the sessions table exists.
    - validateId() makes PHP reject a session ID that is not in the database. Do not remove it, and do not insert
      records in open(), because that would make every ID valid.
    - A session is deleted after SESSION_LIFETIME seconds without a request. The cookie also expires that long after
      it was created.
    - The cookie is marked Secure only when PHP sees HTTPS. Behind a proxy that handles HTTPS, make sure that
      $_SERVER['HTTPS'] is set.
    - Sessions are not locked, so when two requests from one visitor overlap, the last one to finish wins.
    - Migration::createSessionsTable() creates the same table. If you change a column, change it there, in the SQL
      above, and in the documentation (/README.md, /app/views/docs/index.php, and /app/views/docs/setup.php).
    - See /app/models/README.md for the rules shared by every Model.
*/

class Session extends Model implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    private const SESSION_LIFETIME = 86400; // 1 day, in seconds

    private $session_id;

    public function __construct()
    {
        parent::__construct();

        // Set this class as the session handler
        session_set_save_handler($this, true);

        // Register the shutdown function to handle session writes
        register_shutdown_function('session_write_close');

        // Start the session. PHP calls create_sid() below when the visitor needs a new session ID.
        session_start([
            'cookie_lifetime' => self::SESSION_LIFETIME,
            'gc_maxlifetime' => self::SESSION_LIFETIME, // Keep the data as long as the cookie.
            'use_strict_mode' => true, // Accept only the session IDs that validateId() finds in the database.
            'cookie_httponly' => true, // Hide the cookie from JavaScript.
            'cookie_samesite' => 'Lax', // Do not send the cookie with form posts from other sites.
            'cookie_secure' => !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off',
        ]);
    }

    /*
    Opening the Session - The first stage the session goes through
    is the opening of the session file. Here you can perform any
    action you like; the PHP documentation indicates that this function
    should be treated as a constructor, so you could use it to initialize
    class variables if you’re using an OOP approach.

    There is nothing to do here, because the constructor connects to the database. Do not insert the session record
    here. It would make any session ID that a browser sends valid. The write callback adds the record.
    */
    #[ReturnTypeWillChange] function open($savePath, $sessionName): true
    {
        return true;
    }

    /*
	Closing the session occurs at the end of the session life cycle,
	just after the session data has been written. No parameters are
	passed to this callback so if you need to process something here
	specific to the session, you can call session_id() to obtain the ID.
	*/
    #[ReturnTypeWillChange] function close(): true
    {
        $this->session_id = session_id();
        return true;
    }

    /*
    Immediately after the session is opened, the contents of the session
    are read from whatever store you have nominated and placed into the $_SESSION array.
    It is important to understand that this data is not pulled every time you access a
    session variable. It is only pulled at the beginning of the session life cycle when
    PHP calls the open callback and then the read callback.
    */
    #[ReturnTypeWillChange] public function read($session_id)
    {
        $sql = "SELECT session_data FROM sessions WHERE session_id = :session_id";
        $bind = [':session_id' => $session_id];

        // Do not decode HTML entities. It would change the length of the saved data, and PHP could not load it.
        $data = $this->run($sql, $bind, false);

        // Return the session data or an empty string
        return $data[0]['session_data'] ?? '';
    }


    /*
    Writing the data back to whatever store you’re using occurs either at the end of
    the script’s execution or when you call session_write_close().
    */
    #[ReturnTypeWillChange] public function write($session_id, $session_data): true
    {
        $sql = "INSERT INTO sessions (session_id, session_data, session_lastaccesstime) 
                VALUES (:session_id, :session_data, NOW()) 
                ON DUPLICATE KEY UPDATE session_data = :session_data, session_lastaccesstime = NOW()";

        $bind = [
            ':session_id' => $session_id,
            ':session_data' => $session_data,
        ];

        $this->run($sql, $bind);

        return true;
    }

    /*
    Destroying the session manually is essential especially when using sessions
    as a way to secure sections of your application. The callback is called when
    the session_destroy() function is called.

    In its default session handling capability, the session_destroy() function will
    clear the $_SESSION array of all data. The documentation on php.net states that
    any global variables or cookies (if they are used) will not cleared, so if you
    are using a custom session handler like this one you can perform these tasks in
    this callback also.
    */
    #[ReturnTypeWillChange] public function destroy($session_id): true
    {
        $sql = "DELETE FROM sessions WHERE session_id = :session_id";
        $bind = [':session_id' => $session_id];
        $this->run($sql, $bind);

        // Clear the session cookie. The path and domain must match the original cookie, or the browser keeps it.
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);

        return true;
    }

    /*
    Garbage Collection - The session handler needs to cater to the fact that the
    programmer won’t always have a chance to manually destroy session data.
    For example, you may destroy session data when a user logs out, and it is no
    longer needed, but there’s no guarantee a user will use the logout functionality
    to trigger the deletion. The garbage collection callback will occasionally be
    invoked by PHP to clean out stale session data. The parameter that is passed
    here is the max lifetime of the session which is an integer detailing the
    number of seconds that the lifetime spans.
    */
    #[ReturnTypeWillChange] public function gc($lifetime): int|false
    {
        $sql = "DELETE FROM sessions WHERE session_lastaccesstime < DATE_SUB(NOW(), INTERVAL :lifetime SECOND)";
        $bind = [':lifetime' => $lifetime];

        // Return the number of deleted sessions, or false on an error.
        return $this->run($sql, $bind);
    }

    /*
    Generate a new Session ID.
    PHP calls this for a new visitor, for an ID that validateId() rejects, and for session_regenerate_id().
    The result must fit the session_id column, CHAR(32).
    */
    /**
     * @throws \Random\RandomException
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(16)); // Generates a secure 32-character session ID
    }

    /*
    Check that a session ID from a browser exists in the database.
    PHP calls this because use_strict_mode is on. When it returns false, PHP creates a new ID with create_sid().
    */
    public function validateId(string $id): bool
    {
        $bind = [':session_id' => $id];
        $data = $this->select('sessions', 'session_id = :session_id', $bind, 'session_id');

        return !empty($data);
    }

    /*
    PHP calls this instead of the write callback when the session data has not changed.
    It also adds the record for a new visitor whose session is still empty.
    */
    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    /*
	Simple debugger for dumping all the Session data from the database.

	AI GUIDANCE: for local debugging only. The result contains every visitor's session ID, and anyone who has a
	session ID can take over that session. Never display or log it in a real application.
	*/
    public function getSessionData()
    {
        return $this->select('sessions');
    }

}