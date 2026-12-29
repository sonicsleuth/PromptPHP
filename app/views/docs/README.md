# PromptPHP Docs: Summary for AI Agents

This file summarizes the human-readable documentation pages in `/app/views/docs/`. Read it first, then open a page or its source code when you need more detail. Paths that begin with `/app/` or `/public/` are relative to the project root. The root `README.md` covers the framework as a whole.

Each page is a PHP View: mostly HTML, plus calls to the View Helper. The `Docs` Controller (`/app/controllers/Docs.php`) serves most of them.

## Pages

| File | URL | Topic | Summary status |
| --- | --- | --- | --- |
| `index.php` | `/docs` | Main guide: setup, routing, Models, Views, Controllers, sessions, logs | Summarized below |
| `setup.php` | `/setup` (`Setup` Controller) | Creating the sample database tables | Summarized below |
| `passing_data.php` | `/examples/passing_data` (`Examples` Controller) | Passing data from a Controller to a View | Summarized below |
| `api.php` | `/docs/api` | Creating an API interface | Summarized below |
| `language.php` | `/docs/language` | Multi-language applications | Summarized below |
| `redis.php` | `/docs/redis` | Redis Model | Summarized below |
| `rabbitmq.php` | `/docs/rabbitmq` | RabbitMQ Model | Summarized below |
| `aws_s3.php` | `/docs/aws_s3` | AWS S3 Model | Summarized below |
| `gcp_bigquery.php` | `/docs/gcp_bigquery` | Google Cloud BigQuery Model | Summarized below |
| `geocoder.php` | `/docs/geocoder` | US Census Geocoder API | Summarized below |

## index.php: Main Guide

### Setup

- Run `docker compose up` in the project root, then open http://localhost. Code changes take effect without a restart.
- Open http://localhost/setup to create the sample `users`, `logs`, and `sessions` tables.
- Load any new core class (`/app/core/`) in `/app/init.php`.

### Routing

- Default URL format: `/controller/method/param1/param2`.
- An unknown Controller, or a missing required parameter, returns `/app/views/errors/404.php` with status 404. An unknown method calls `index()` and passes the segment to it.
- Custom routes go in `/app/config/routes.php` as `$route['pattern'] = 'destination';`, without leading or trailing slashes.
- `:num` matches digits. `:any` matches any characters, including `/`. Use `([^/]+)` to match one segment.
- `(:num)` and `(:any)` also work, but the added parentheses count as an extra back-reference. With more than one wildcard, leave the parentheses out so that `$1`, `$2`, and so on line up.
- Regular expressions are allowed. Use `$1` for back-references.
- Patterns are case-insensitive and match anywhere in the URL. Start a pattern with `^` to match only at the start.
- The first matching route wins. Routes do not block the default URL mapping.

### Models

- Location: `/app/models/`. The file name is CamelCase and the class name is identical. Extend `Model` (`/app/core/Model.php`), and call `parent::__construct()` if you define a constructor.
- Never give a Model and a Controller the same class name, because PHP cannot load both. Use a plural Controller name (`Users`) and a singular Model name (`User`).
- Pass values as bound parameters, for example `[':id' => 12]`.

| Method | Returns |
| --- | --- |
| `select($table, $where, $bind)` | A list of records |
| `selectOne($table, $where, $bind)` | One record, or `false` if there is no match |
| `selectExtended($sql, $bind)` | A list of records from custom SQL, even for a single match |
| `insert($table, $data)` | The last insert ID |
| `update($table, $data, $where, $bind)` | The number of rows changed |
| `delete($table, $where, $bind)` | `true` if the statement ran |

- All of these methods return `false` on an SQL error, and the message goes to the PHP error log.
- Results are returned exactly as stored. HTML entities are not decoded unless you pass `true` as the last argument of a select method.
- A failed connection displays the error page `/app/views/errors/500.php`.
- `insert()` and `update()` drop any `$data` key that does not match a column name.
- When nothing matches, `select()` and `selectExtended()` return an empty list (`[]`).

### Views

- Location: `/app/views/`, in any sub-directory. Views must be PHP files. Omit the `.php` extension when loading one.
- Load the View Helper in the Controller's constructor: `$this->load_helper(['view']);`. It is not loaded by default.
- `extend_view(['common/header'], $data)` includes a View fragment. `$data` is required; pass `[]` if there is none.
- `load_style(['main'])` loads `/public/css/main.css`. `load_script(['main'])` loads `/public/js/main.js`.

### Controllers

- Location: `/app/controllers/`. The file name is CamelCase and the class name is identical. Extend `Controller`.
- Load a Model with `$this->model('User')` and a View with `$this->view('path/name', $data)`.
- In the View, each key of `$data` is also a variable: `$data['user']` and `$user` are the same value. The keys `data`, `view`, and `viewFile` are reserved and are available only through `$data`.
- Multi-word names are hyphenated in URLs: `UserHistory` becomes `/user-history`. Include any sub-directory: `/directory/user-history/method`.

### Sessions

- `$this->model('Session');` turns on database sessions. Then use `$_SESSION` as normal, without calling `session_start()`.
- Requires the `sessions` table. Working example: `/docs/session`.
- A session is deleted after one day without a request. A session ID that is not in the database is replaced with a new one.
- `getSessionData()` returns every session record, for debugging.
- If Chrome loses the session cookie, add `/public/favicon.ico`.

### Logs

- `$this->log = $this->model('Log');` then `$this->log->addMessage($event_type, $event_script, $event_message);`.
- Requires the `logs` table. Suggested message format: `ClassName::MethodName::message`.
- `writeMessageToLocalLogFile()` takes the same arguments and writes to `logs/<event_type>.log` in the project root, but only when the `ENVIRONMENT` environment variable is `localhost` for PHP.
- `addMessage()` always writes to the database. It also writes the local file when that same environment variable is `localhost`. The `ENVIRONMENT` constant in `/public/index.php` has no effect on this.

## setup.php: Setting Up the Database

- `/setup` shows the page. `/setup/migrateUp` runs the setup. Code: `/app/controllers/Setup.php` and `/app/models/Migration.php`.
- **Destructive:** `/setup/migrateUp` drops and recreates the `users`, `logs`, and `sessions` tables. `/setup/migrateDown` drops all three. Both run on a plain GET request with no confirmation, so do not open them without the user's approval.
- The page displays the database password, and the setup routes have no login. They return 404 unless the `ENVIRONMENT` constant in `/public/index.php` is `development`.
- Database settings come from `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in the `php` service of `docker-compose.yml`. `/app/config/database.php` reads them.
- After either route runs, the page shows whether it succeeded or failed. `Migration::isSetupComplete()` checks that all three tables exist and that `users` and `logs` contain records.

| Table | Columns | Sample data |
| --- | --- | --- |
| `users` | `id`, `username`, `password`, `role` | 3 users, with passwords hashed by `password_hash()` |
| `logs` | `event_type`, `event_message`, `event_script`, `event_datetime` | 3 log records |
| `sessions` | `session_id`, `session_data`, `session_lastaccesstime` | None |

The `users` examples in `index.php` use other columns, such as `name` and `dept`. They are illustrations and do not match this sample table.

## passing_data.php: Passing Data from a Controller to a View

- A working example at `/examples/passing_data`. Code: `Examples::passing_data()` in `/app/controllers/Examples.php` and `getUsers()` in `/app/models/User.php`. It needs the sample `users` table from `/setup`.
- In the Controller: `$this->view('docs/passing_data', ['users' => $users, 'is_admin' => 'yes']);`.
- In the View, use either `$data['users']` or `$users`. Each key of `$data` becomes a variable with the same name.
- Check `!empty($users)` before looping, because the list can be empty.
- Escape user-supplied values with `htmlspecialchars()` before displaying them in HTML. The framework does not escape them.
- `getUsers()` leaves out the `password` column on purpose. Never pass passwords to a View, even when they are hashed.

## api.php: Creating API Interfaces

- Start from the template `/app/controllers/api/ApiTemplate.php`: copy it within `/app/controllers/api/`, rename the class to match the file, and fill in the `TODO` sections. `SalesReport.php` is called at `/api/sales-report/<method>`.
- Clients send the token in the `Api-Token` header. The template's token comes from the `API_TOKEN_TEMPLATE` environment variable, read in `/app/config/api.php`. Set it in `.env`, then run `docker compose up -d`; without it, every request returns status 401. Never hard-code real tokens.
- Every template endpoint starts with `$this->authenticateToken($this->validAuthTokens);`. Add this line to every new method; a method without it is public. A missing or invalid token returns status 401.
- Responses are JSON: `status`, `message`, and optionally `data`. `jsonResponse()` sends the response and ends the script.

| Endpoint | HTTP method | Request data |
| --- | --- | --- |
| `/api/ApiTemplate/create` | POST | `multipart/form-data` |
| `/api/ApiTemplate/read` or `/read/<id>` | GET | None |
| `/api/ApiTemplate/update/<id>` | PUT | `application/x-www-form-urlencoded` |
| `/api/ApiTemplate/delete/<id>` | DELETE | None |

## language.php: Language Dictionaries

- The first URL segment selects the language: `/fr/docs/language`. With no language segment, the default language is used.
- Set `$config['default_language']` and `$config['available_languages']` in `/app/config/config.php`. The included codes are `en`, `fr`, and `es`, in lowercase.
- Each available language needs a file named `/app/languages/<code>_lang.php` that defines the `LANG` array. Every file must have the same keys. If the file is missing, the default language is used and the problem goes to the PHP error log.
- `LANG` is loaded automatically. Display a term with `echo LANG['Welcome'];`.
- An unavailable language code in the URL returns the "Page not found" page with status 404.
- `language_url('/path')`, in `/app/helpers/language.php`, adds the current language to a link: `/en/path`. Load the Helper first.

## redis.php: Using Redis

- Class: `RedisModel` in `/app/core/plugins/Redis.php`, loaded in `/app/init.php`. Create it with `new RedisModel()`; do not load it with `$this->model()`. (`Redis` is the PHP extension's own class.)
- Connection settings: `REDIS_HOST` and `REDIS_PORT` environment variables, read in `/app/config/redis.php`.
- Methods: `set($key, $value)`, `get($key)` (returns `false` if the key does not exist), `exists($key)`, `delete($key)`, and `keys($pattern)`.
- `new RedisModel()` throws a `RuntimeException` if it cannot connect.
- Store arrays as JSON: `json_encode()` before `set()`, and `json_decode($value, true)` after `get()`.
- `set()` has no expiry option, so a cached value stays until it is replaced or deleted.
- Do not treat Redis as permanent storage. `docker compose down` removes its data.
- Live example: `/docs/redis`, in `Docs::redis()`.

## rabbitmq.php: Using RabbitMQ

- Class: `RabbitMQ` in `/app/core/plugins/RabbitMQ.php`, loaded in `/app/init.php`. It uses the `php-amqplib` library from `composer.json`.
- Connect: `new RabbitMQ(RABBITMQ_HOST, RABBITMQ_PORT, RABBITMQ_DEFAULT_USER, RABBITMQ_DEFAULT_PASS)`. Call `close()` when finished. These settings come from `.env`, with defaults in `docker-compose.yml`.
- Before sending: `createQueue('user_queue', ['user.*'])`. A message published before its queue exists is lost. Calling it again is safe.
- Send: `publish('user.created', $body)`. Messages go to a topic exchange, so `user.*` matches `user.created`.
- Receive: `consume('user_queue', ['user.*'], $callback, $status_messages)`. The fourth argument is optional: a string variable that receives a note if no message arrives or an error occurs.
- `consume()` handles one message per call and stops after 5 seconds without one. The callback must call `$msg->ack()`, or the message is delivered again.
- Queues and waiting messages survive a RabbitMQ restart, but not `docker compose down`.
- Live example: `/docs/rabbitmq`, in `Docs::rabbitmq()`. It takes more than 5 seconds to load.

## aws_s3.php: Using AWS S3

- Class: `AWS_S3_Model` in `/app/core/plugins/AWS_S3.php`, loaded in `/app/init.php`. Create it with `new AWS_S3_Model()`. It works with one bucket.
- Settings: `AWS_BUCKET_NAME`, `AWS_REGION`, `AWS_VERSION`, `AWS_ACCESS_KEY`, and `AWS_SECRET_KEY`, read in `/app/config/aws.php`. Set them in `.env`; `docker-compose.yml` passes them to PHP. Run `docker compose up -d` after a change. Never commit real keys.
- `uploadFile($key, $path)` returns the file's URL. `updateFile($key, $path)` does the same and replaces the existing file.
- `downloadFile($key, $savePath)` returns the save path. `deleteFile($key)` returns a confirmation message.
- `listFiles()` returns up to 1,000 files, or an empty array if the bucket is empty.
- `getFileTimestamp($key)` returns the last-modified date. `getFileSize($key)` returns the size in bytes.
- On an error, every method returns `false` and writes the message to the PHP error log. Check for `=== false`.
- Live example: `/docs/aws_s3_example`, in `Docs::aws_s3_example()`. It writes to the configured bucket and to `/public/img/`.

## gcp_bigquery.php: Using Google Cloud BigQuery

- Class: `GCP_BigQuery` in `/app/core/plugins/GCP_BigQuery.php`, loaded in `/app/init.php`. Create it with `new GCP_BigQuery()`, or write a Model with `class PageView extends GCP_BigQuery` and load that with `$this->model('PageView')`.
- Settings: `GCP_PROJECT_ID`, `GCP_BIGQUERY_DATASET`, `GCP_BIGQUERY_LOCATION`, and `GCP_KEY_FILE`, read in `/app/config/gcp.php`. Set them in `.env`, and run `docker compose up -d` after a change. The service account key file goes in `/.gcp/`, which Git ignores. Never commit it or put it in `/public/`.
- The methods and arguments match the base Model: `select()`, `selectOne()`, `selectExtended()`, `insert()`, `update()`, `delete()`, and `run()`. Placeholders are `:name` or `@name`. The SQL is GoogleSQL.
- `insert()` returns the number of rows added, not an ID. Create the ID first, for example with `bin2hex(random_bytes(16))`. `update()` returns the number of rows that match.
- In conditions and custom SQL, the PHP type sets the parameter type, so bind `5` and not `'5'` for a number column. For a list, use `IN UNNEST(:ids)` with an array.
- `INT64`, `FLOAT64`, and `BOOL` are returned as PHP types. `NUMERIC` and `JSON` are text, and `TIMESTAMP` is text in UTC.
- Statements are slow and can cost money. Name the columns you need, because `LIMIT` does not usually lower the cost. Use MySQL for data that every page needs.
- On an error, every method returns `false` and writes the message to the PHP error log. Check for `=== false`. Incomplete settings or an unreadable key file throw a `DatabaseConnectionException` when you create it.
- The page has no live example, so opening it does not contact Google.

## geocoder.php: Using the US Census Geocoder

- Class: `Geocoder` in `/app/core/plugins/Geocoder.php`, loaded in `/app/init.php`. Create it with `new Geocoder()`. It needs internet access but no API key, and covers US addresses only.
- `geocodeSingleAddress("street, city, state zip")` returns a JSON string. Matches are in `result.addressMatches[]`: `matchedAddress`, `coordinates.x` (longitude), and `coordinates.y` (latitude). The list is empty if there is no match.
- `geocodeMultipleAddresses($temp_filename, $addresses, $upload_name)` returns a CSV string with one line per address. Connect lines to your data by id, not by order.
- Each address needs `id`, `street`, `city`, `state`, and `zip`, in that order. `id` (unique) and `street` are required; use `''` for other missing values. The limit is 10,000 addresses per call.
- `$temp_filename` is only a prefix. The Model creates a uniquely named file in the system's temporary directory and always deletes it.
- On a failure, both methods return `false` and write the message to the PHP error log. Check for `=== false`.
- Live example: `/docs/geocoder`, in `Docs::geocoder()`.
