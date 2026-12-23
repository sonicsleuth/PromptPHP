# PromptPHP Startup: Guide for AI Agents

Read this file before you change `/public/index.php` or `/app/init.php`. Together they start the application on every request. Paths that begin with `/app/` or `/public/` are relative to the project root.

## The Two Files

| File | Role | Contains |
| --- | --- | --- |
| `/public/index.php` | The front-loader: the single entry point for every page | Environment, time zone, folder paths, and the list of config files to load. It starts the application. |
| `/app/init.php` | The class loader | The list of Composer libraries, core classes, and plugins to load. It starts nothing itself. |

`index.php` answers "how is this application set up?", and `init.php` answers "which classes does it need?".

They are in different folders for security. The web server can send visitors any file in `/public/`, but nothing in `/app/`. `index.php` is the only PHP file that visitors reach directly. For the same reason, this README is here and not in `/public/`, where anyone could download it.

## What Happens on Each Request

1. `/public/.htaccess` checks the address. If it is a real file, such as `/css/main.css`, the server sends that file and no PHP runs. Every other address goes to `/public/index.php`, with the path in `$_GET['url']`.
2. `/public/index.php` then does the following, in this order:
   1. Defines `ENVIRONMENT`, and sets the time zone and error reporting.
   2. Defines the path constants, such as `BASE_PATH` and `VIEWS_PATH`.
   3. Loads the files in `/app/config/`. They define the connection constants, `$config`, and `$route`.
   4. Loads `/app/init.php`.
3. `/app/init.php` loads the Composer libraries, then `App`, `Controller`, and `Model`, and then the plugins.
4. `/public/index.php` runs `new App($config, $route)`. `App` finds the Controller and method for the URL, and calls it. See `/app/core/README.md`.

Controllers, Models, Views, Helpers, and languages are not listed in either file. The framework loads them when a request needs them.

## Why the Order Matters

- **Path constants come first.** `init.php`, `config.php`, and many other files in `/app/` stop with "No direct script access allowed" if `BASE_PATH` is not defined.
- **Config files come before `init.php`,** so that every setting exists before any class uses it.
- **`new App()` comes last,** because it handles the whole request. Code after it runs only after the page is built.

## Path Constants

| Constant | Value | Used for |
| --- | --- | --- |
| `WEB_ROOT` | `/` | Links to styles and scripts in the browser |
| `BASE_PATH` | The full server path of `/public` | The "No direct script access" check. It is not the project root. |
| `CONTROLLERS_PATH`, `MODELS_PATH`, `VIEWS_PATH`, `HELPERS_PATH`, `LANGUAGE_PATH` | `../app/controllers/`, `../app/models/`, and so on | Loading files from each folder |
| `APPLICATION_PATH`, `SELF` | `../app/`, `index.php` | Not used by the framework |

The `../` paths are relative to `/public/`, which is the working directory during a web request. A script that runs from another directory, such as a command line script, cannot load `index.php` or `init.php` unless it first runs `chdir()` to `/public`.

## Where to Make a Change

| Task | `/public/index.php` | `/app/init.php` |
| --- | --- | --- |
| Set the environment, time zone, or a folder path | Edit the value | No change |
| Add a config file | Add a `require_once` line above the one for `init.php` | No change |
| Add a core class or plugin | Add its config file, if it has one | Add a `require_once` line |
| Turn off a plugin | Remove its config line, if it has one | Remove its line |
| Add a Composer library | No change | No change. Run `docker compose exec php composer require vendor/package`. |
| Add a Controller, Model, View, Helper, or language | No change | No change. See the README of that folder. |

If you turn off a plugin, its documentation page, such as `/docs/redis`, stops working.

## Rules

- Do not put page logic, database queries, or HTML in either file. They run on every request.
- Do not add another PHP file to `/public/`. Add a Controller instead, so that the request goes through the framework.
- Never put a password, key, or note in `/public/`. Visitors can download it.
- Use `define()` for a new path or setting, and keep it above the line that loads `init.php`.

## The ENVIRONMENT Constant

`ENVIRONMENT` in `/public/index.php` accepts three values:

| Value | PHP errors | Setup and `phpinfo()` pages |
| --- | --- | --- |
| `development` | Shown on the page, and logged | Available |
| `testing`, `production` | Logged, but not shown on the page | "Page not found" |

Any other value stops the application. Set it to `production` before you deploy. To read the error log, run `docker compose logs php`.

## If the Site Does Not Load

| Symptom | Likely cause |
| --- | --- |
| `Failed opening required '../vendor/autoload.php'` | The libraries are missing. Run `docker compose exec php composer install`. |
| `Undefined array key` with the name of a setting | An environment variable is missing. See `/app/config/README.md`. |
| `No direct script access allowed` | A file was loaded before `BASE_PATH` was defined. |
| `Class "..." not found` for a plugin | Its line is missing from `/app/init.php`. |
| The "Something went wrong" page | The database connection failed. Run `docker compose logs php` to see why. |
| A blank page | PHP stopped with an error, and `ENVIRONMENT` is `testing` or `production`, which hides it. Run `docker compose logs php` to read it. |

## Checklist Before You Finish

1. The order in `/public/index.php` is still: constants, config files, `init.php`, `new App()`.
2. Every file that you added with `require_once` exists.
3. These still load: `/`, `/docs`, `/docs/session`, and `/css/main.css`. An unknown address, such as `/xx`, shows "Page not found".
4. The tables in this file match the code.
