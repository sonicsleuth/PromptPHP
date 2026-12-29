# PromptPHP Core: Guide for AI Agents

Read this file before you change anything in `/app/core/`. These files handle every request, so a mistake here breaks the whole application. Most tasks do not need a change here: add a Controller, Model, View, Helper, or route instead. Paths that begin with `/app/` or `/public/` are relative to the project root.

## Files

| File | Class | Purpose |
| --- | --- | --- |
| `App.php` | `App` | Reads the URL, applies routes, loads the language, and calls the Controller |
| `Controller.php` | `Controller` | Base class for Controllers. Loads Models, Views, and Helpers. |
| `Model.php` | `Model` | Base class for Models. Runs database queries through PDO. |
| `model_error.css` | None | Styles for the base Model's optional error display |
| `plugins/AWS_S3.php` | `AWS_S3_Model` | Files in an AWS S3 bucket |
| `plugins/GCP_BigQuery.php` | `GCP_BigQuery` | Queries in Google Cloud BigQuery, with the same methods as `Model` |
| `plugins/Geocoder.php` | `Geocoder` | US address lookup, through the US Census service |
| `plugins/RabbitMQ.php` | `RabbitMQ` | Messages, through a RabbitMQ server |
| `plugins/Redis.php` | `RedisModel` | Cache, in a Redis server |

## What Happens on Each Request

1. `/public/.htaccess` sends every address that is not a real file to `/public/index.php`, with the path in `$_GET['url']`.
2. `/public/index.php` defines the path constants (`CONTROLLERS_PATH`, `MODELS_PATH`, and so on), loads the files in `/app/config/`, and loads `/app/init.php`.
3. `/app/init.php` loads the classes in this folder. For steps 1 to 3 in detail, see `/app/README.md`.
4. `new App($config, $route)` handles the request:
   1. `parseUrl()` splits the URL into segments. `remapUrl()` applies the first matching route.
   2. The first segment selects the language, if it is in `$config['available_languages']`, and is then removed. The dictionary is loaded as `LANG`.
   3. Each remaining segment is tried as a Controller, such as `Docs.php`, or as a sub-directory, such as `api/`.
   4. The next segment is the method, if the Controller has a public method with that name.
   5. The rest are passed to the method as strings.

| URL | Call |
| --- | --- |
| `/` | `Home::index()` |
| `/docs` | `Docs::index()` |
| `/docs/redis` | `Docs::redis()` |
| `/fr/docs/language` | `Docs::language()`, with the French dictionary |
| `/api/sales-report/read/5` | `SalesReport::read('5')` in `/app/controllers/api/` |
| `/docs/unknown` | `Docs::index('unknown')`, because `Docs` has no such method |
| `/unknown` | The "Page not found" page, with status 404 |
| `/users/report`, when `report($id)` requires a value | The "Page not found" page, with status 404 |

## App.php

- The default Controller, default method, and languages are set in `/app/config/config.php`. Routes are in `/app/config/routes.php`.
- Every public method of a Controller can be called from a URL.
- **Security:** URL segments come from the visitor. `App.php` accepts only letters, numbers, hyphens, and underscores in a Controller path, and runs only classes that extend `Controller`. Keep both checks. Without them, a URL can load a Model and run SQL.
- Values in the URL are always strings, and are passed to the method unchanged, including spaces and accented letters. Check them, and never use one in a file path, a class name, or a `$this->model()` call.
- If a parameter is declared `int` or `float` and the URL value is not a number, the result is 404.
- The error pages are `/app/views/errors/404.php` and `/app/views/errors/500.php`. The second one is displayed when the database connection fails.

## Controller.php

| Method | Result |
| --- | --- |
| `$this->model('User')` | A new `User` Model. Throws a `RuntimeException` if the file does not exist. |
| `$this->view('docs/index', $data)` | Displays the View. Throws a `RuntimeException` if the file does not exist. |
| `$this->load_helper(['view'])` | Loads the Helper. Throws a `RuntimeException` if the file does not exist. |
| `$this->notFound()` | Displays the "Page not found" page with status 404, and stops |

- Keep these methods protected, so that they cannot be called from a URL.
- The `$data` keys `view`, `viewFile`, and `data` do not become variables. Read them as `$data['view']`.
- `/app/controllers/README.md` explains how to write a Controller.

## Model.php

- `/app/models/README.md` lists each method and its return values.
- SQL errors return `false` and do not throw an exception. The message is in `$this->error` and in the PHP error log.
- A failed connection throws a `DatabaseConnectionException`, which `App.php` handles.
- Results are returned exactly as stored.
- Table names, column names, and `$where` text go into the SQL unchanged. Only bound values are safe for data from a request.
- The connection settings are in `/app/config/database.php`. MySQL is the supported database.

## Plugins

- Create a plugin with `new`, such as `new RedisModel()`. Do not use `$this->model()`, which looks only in `/app/models/`.
- `/app/init.php` loads every plugin on every request. To turn one off, remove its line there and its config line in `/public/index.php`.
- `RabbitMQ.php`, `AWS_S3.php`, and `GCP_BigQuery.php` need the Composer libraries, which `/app/init.php` loads. If they are missing, run `docker compose exec php composer install`.
- Settings come from environment variables, read in `/app/config/`. Never write a password or key in a PHP file.
- If a service is not available, the reason goes to the PHP error log (`docker compose logs php`), and:

| Plugin | Result |
| --- | --- |
| `AWS_S3_Model` | Each method returns `false` |
| `GCP_BigQuery` | Each method returns `false`. Incomplete settings or an unreadable key file throw a `DatabaseConnectionException` when you create it. |
| `Geocoder` | Both methods return `false` |
| `RabbitMQ` | Throws an exception when you create it. This one is not logged, so log it yourself. |
| `RedisModel` | Throws a `RuntimeException` when you create it |

### Adding a Plugin

Add a plugin when several parts of the application need the same outside service.

1. Create `/app/core/plugins/MyService.php` with one class. Begin it with `<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');`
2. Add its settings to `docker-compose.yml`, read them in `/app/config/my_service.php`, and load that file in `/public/index.php`.
3. Load the class in `/app/init.php`.
4. Set a timeout on every network call, and do not display errors from inside the class.
5. Add it to the tables above, and add a documentation page.

## Checklist Before You Finish

1. The change cannot be made outside `/app/core/`.
2. These still work: `/`, `/docs`, `/docs/session`, `/fr/docs/language`, `/examples/passing_data`, `/api/ApiTemplate/read` with and without a token, and an address that does not exist.
3. The method names, arguments, and return values that Controllers and Models use are unchanged, or every use is updated.
4. This file, the root `README.md`, and `/app/views/docs/` match the code.
