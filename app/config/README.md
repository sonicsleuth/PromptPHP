# PromptPHP Config: Guide for AI Agents

Read this file before you change a setting in `/app/config/`. The files in this folder configure the MVC application: its default page, languages, URL routes, database, and connections to other services. They hold settings only. Paths that begin with `/app/` or `/public/` are relative to the project root.

## Files

| File | Defines | Used by |
| --- | --- | --- |
| `config.php` | `$config`: the default Controller and method, languages, and how the URL is read | `/app/core/App.php` |
| `routes.php` | `$route`: custom URL routes | `/app/core/App.php` |
| `database.php` | `DB_DRIVER`, `DB_HOSTNAME`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `/app/core/Model.php` |
| `redis.php` | `REDIS_HOST`, `REDIS_PORT` | `/app/core/plugins/Redis.php` |
| `rabbitmq.php` | `RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_DEFAULT_USER`, `RABBITMQ_DEFAULT_PASS` | Controllers that use the RabbitMQ plugin |
| `aws.php` | `AWS_BUCKET_NAME`, `AWS_REGION`, `AWS_VERSION`, `AWS_ACCESS_KEY`, `AWS_SECRET_KEY` | `/app/core/plugins/AWS_S3.php` |
| `gcp.php` | `GCP_PROJECT_ID`, `GCP_BIGQUERY_DATASET`, `GCP_BIGQUERY_LOCATION`, `GCP_KEY_FILE` | `/app/core/plugins/GCP_BigQuery.php` |
| `api.php` | `API_TOKEN_TEMPLATE` | `/app/controllers/api/ApiTemplate.php` |

`/public/index.php` loads all of these on every request, before `/app/init.php`. A new file here does nothing until you add it there.

## Where the Values Come From

- `config.php` and `routes.php` contain their values directly. Edit the file, and the change takes effect on the next request.
- The other files read environment variables from `$_ENV` and define them as constants. The `php` service in `/docker-compose.yml` sets those variables. Change a value there or in `.env`, not in the PHP file, and then run `docker compose up -d`.
- The AWS, BigQuery, RabbitMQ, and API token values come from the `.env` file in the project root. Copy `.env-example` to create it. The database and Redis values are in `docker-compose.yml`.
- `GCP_KEY_FILE` is the path of a Google key file inside the container, such as `/srv/app/.gcp/key.json`. Keep the file in `/.gcp/`, which Git ignores.
- If `.env` has no `API_TOKEN_TEMPLATE`, the API template rejects every request. If it has no RabbitMQ values, the defaults in `docker-compose.yml` are used.

**Security:** Never write a password, key, or token in a file in this folder, and never copy one into documentation, a log message, or a reply. The values in `docker-compose.yml` are samples for local development. Use different ones on a public site.

## config.php

| Setting | Purpose |
| --- | --- |
| `default_controller` | The Controller for the address `/`. |
| `default_method` | The method to call when the URL does not name one. |
| `default_language` | The language to use when the URL does not name one. |
| `available_languages` | The language codes allowed in the URL. Each one needs a file in `/app/languages/`. |
| `uri_protocol` | Where to read the address from. Keep `DEFAULT`, which matches `/public/.htaccess`. |
| `default_controller_path_case` | The letter case of sub-directory names in `/app/controllers/`. Keep `lowercase`. |

## routes.php

- Add a route as `$route['pattern'] = 'controller/method/$1';`, without leading or trailing slashes. The root `README.md` explains the pattern rules.
- You do not need a route when the URL already matches the Controller and method.
- The first matching route wins, so put specific routes before general ones.
- A pattern matches anywhere in the URL. Begin it with `^` to match only at the start, for example `^product/:num`.
- The routes at the end of the file are samples, and they are commented out. Keep the line `$route = [];`, because the framework needs `$route` even when there are no routes.

## Adding a Setting

- **For the application itself:** add a key to `$config` in `config.php`. Only `App.php` receives `$config`. For a value that Controllers, Models, or Views need, add a constant to `/app/helpers/globals.php` instead.
- **For an outside service, or any secret value:**
  1. Add the environment variable to the `php` service in `/docker-compose.yml`. For a secret, use `MY_SERVICE_KEY: ${MY_SERVICE_KEY}`, put the value in `.env`, and add the name with a placeholder value to `.env-example`.
  2. Create `/app/config/my_service.php` with `define('MY_SERVICE_KEY', $_ENV['MY_SERVICE_KEY']);`
  3. Load the file in `/public/index.php`, with the other config files.
  4. Run `docker compose up -d`.

A missing environment variable causes an `Undefined array key` warning that names the variable.

## Settings in Other Files

| Setting | Location |
| --- | --- |
| `ENVIRONMENT` (`development`, `testing`, or `production`), time zone, and folder paths | `/public/index.php` |
| Which core classes and plugins are loaded | `/app/init.php` |
| Upload size and time limits | `/.apache/custom.ini` |

`ENVIRONMENT` in `/public/index.php` controls PHP error display, the setup pages, and the `phpinfo()` pages. Set it to `production` before you deploy the application.

## Checklist Before You Finish

1. No password, key, or token is in a PHP file, this file, or `.env-example`.
2. Every constant that a config file reads from `$_ENV` is set in `docker-compose.yml`.
3. A new config file is loaded in `/public/index.php`.
4. After a route change, these still work: `/`, `/docs`, `/docs/session`, and `/fr/docs/language`.
5. The tables in this file match the code.
