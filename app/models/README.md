# PromptPHP Models: Guide for AI Agents

Read this file before you add or change a Model in `/app/models/`. Each PHP file here also has an `AI GUIDANCE` comment with the rules for that file. Paths that begin with `/app/` or `/public/` are relative to the project root. The root `README.md` covers the framework as a whole.

## Models in This Folder

| File | Class | Table | Purpose |
| --- | --- | --- | --- |
| `User.php` | `User` | `users` | Sample data Model. Copy its structure for a new Model. |
| `Log.php` | `Log` | `logs` | Saves log messages to the database, and optionally to local files. |
| `Session.php` | `Session` | `sessions` | Stores PHP sessions in the database. |
| `Migration.php` | `Migration` | All three | Creates, fills, and drops the sample tables for `/setup`. |

The Redis, RabbitMQ, AWS S3, and Geocoder classes are plugins, not part of this folder. They are in `/app/core/plugins/`.

## Rules for Every Model

- Use a singular CamelCase name, and give the file and the class the same name: `OrderItem.php` contains `class OrderItem`.
- Never give a Model and a Controller the same name, because PHP cannot load both. Models are singular (`User`), and Controllers are plural (`Users`).
- Keep the first line of each file: `<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');`
- Extend `Model`, and call its methods directly: `$this->select(...)`. Do not create a second `new Model()` inside a Model.
- You do not need a constructor. If you add one, call `parent::__construct()` in it, which connects to the database.
- Load a Model in a Controller with `$this->model('User')`. It throws a `RuntimeException` if the file does not exist. Models are not autoloaded.
- Put database queries in Models. Do not put HTML, `echo`, or request handling (`$_GET`, `$_POST`) in them.
- Use the base Model's methods instead of using PDO directly.
- Pass every value as a bound parameter. Table names, column names, and `$where` text are placed in the SQL unchanged, so never take them from a request.
- Declare parameter and return types.

## Adding a Model

This example assumes a `products` table with the columns `id`, `name`, and `price`.

```php
<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

class Product extends Model
{
    /**
     * @return array|bool
     * Return one product, or false if there is no match or the query fails.
     */
    public function getProduct(int $id): array|bool
    {
        return $this->selectOne('products', 'id = :id', [':id' => $id], 'id, name, price');
    }

    /**
     * @return bool
     * Add a product. Returns true if it was saved.
     */
    public function addProduct(string $name, float $price): bool
    {
        return $this->insert('products', ['name' => $name, 'price' => $price]) !== false;
    }
}
```

To have `/setup` create the table as well, follow the steps in the `AI GUIDANCE` comment at the top of `Migration.php`.

## Return Values

SQL errors do not throw an exception. The method returns `false` instead, so compare with `=== false`. The message and the SQL go to the PHP error log, without the bound values. A failed connection does throw an exception, and `App.php` then displays an error page.

| Method | On success | When nothing matches |
| --- | --- | --- |
| `select($table, $where, $bind, $fields)` | A list of records | `[]` |
| `selectOne($table, $where, $bind, $fields)` | One record | `false`, the same as an error |
| `selectExtended($sql, $bind)` | A list of records | `[]` |
| `insert($table, $data)` | The last insert ID, as a string | Does not apply |
| `update($table, $data, $where, $bind)` | The number of rows changed | `0` |
| `delete($table, $where, $bind)` | `true` | `true` |
| `run($sql, $bind)` | Depends on the statement | Depends on the statement |

- `insert()` returns `"0"` for a table without an auto-increment column, such as `logs`. PHP treats `"0"` as false, so `if ($this->insert(...))` is wrong there.
- `update()` returns `0` when the new values equal the old ones. That is not an error.
- `run()` returns the same values as the methods above for `SELECT`, `INSERT`, and `UPDATE`, the number of rows for `DELETE`, and `true` for statements without results, such as `CREATE`, `ALTER`, and `DROP`.
- After a failure, `$this->error` holds the error message. The base Model has already logged it. Do not display it to visitors.
- `insert()` and `update()` drop any `$data` key that does not match a column name, without a warning. Check the spelling of keys.
- The select methods return text exactly as it is stored. Always escape it with `htmlspecialchars()` when you display it. To decode HTML entities, pass `true` as the last argument, `$entity_decode`.

## User.php

- `getUsers()` returns every user, or `[]`. An SQL error also returns `[]`.
- The records leave out the `password` column on purpose. Do not add it. To check a login, write a separate method that selects the hash for one user, and compare it with `password_verify()`.

## Log.php

- `addMessage($type, $script, $message)` returns `true` if the record was saved.
- Limits: 45 characters for the type, 255 for the script, and 64 KB for the message. With MySQL's default settings, a longer value is rejected and the record is not saved.
- When the `ENVIRONMENT` environment variable is `localhost`, `addMessage()` also writes to a local file. A file error goes to the PHP error log and does not change the result.
- `writeMessageToLocalLogFile()` takes the same arguments and writes only the local file, under the same condition. It throws a `RuntimeException` if it cannot write.
- The event type becomes the local file name. Characters other than `a-z`, `0-9`, `-`, and `_` are replaced with `_`.
- `getLogs()` returns the whole table, or `false` on an SQL error.

## Session.php

- `$this->model('Session');` starts the session. Call it once per request, before any output. Then use `$_SESSION` as normal.
- Never call `session_start()`, or call `open()`, `read()`, `write()`, `close()`, `destroy()`, or `gc()` from a Controller.
- After a successful login, call `session_regenerate_id(true)`.
- A session is deleted after one day without a request. To change that, edit `SESSION_LIFETIME` in `Session.php`.
- A session ID that is not in the database is rejected and replaced. This depends on `validateId()` and on `open()` not inserting records.
- Database errors go to the PHP error log, and the page continues with a session that is not saved.
- `getSessionData()` returns every visitor's session ID. Use it only for local debugging.

## Migration.php

- **Warning:** `/setup/migrateUp` drops and recreates all three tables, and `/setup/migrateDown` drops them. Neither asks for confirmation or a login. Do not run them on data that matters. They work only when the `ENVIRONMENT` constant in `/public/index.php` is `development`.
- The create and drop methods return `true` on success and `false` on an SQL error. Dropping a table that does not exist also returns `true`. Use `isSetupComplete()` to check the whole setup.
- Sample passwords are stored with `password_hash()`. Do the same for real users. The sample passwords are public, so never use those accounts in a real application.

## Checklist Before You Finish

1. The file name, class name, and `$this->model()` name match exactly, including capital letters.
2. Every value from outside the code is a bound parameter.
3. Each result is checked with `=== false` where an error matters.
4. If a table changed, `Migration.php`, the SQL in the Model's comments, and the documentation in `/README.md` and `/app/views/docs/` all match.
5. If you added, removed, or changed a Model, this file is up to date.
