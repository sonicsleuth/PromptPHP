# PromptPHP: Instructions for AI Agents

PromptPHP is a PHP MVC framework. It runs in Docker with PHP 8.5, Apache, and MySQL 8.

## Read First

Before you change a file, read the README of its folder. It has the rules, examples, and a checklist. Most PHP files also have an `AI GUIDANCE` comment.

| Task | Read |
| --- | --- |
| Understand the framework | `README.md` |
| Add or change a page or an API | `app/controllers/README.md` |
| Add or change a database query or table | `app/models/README.md` |
| Use shared functions, or load styles and scripts | `app/helpers/README.md` |
| Change a setting or a URL route | `app/config/README.md` |
| Change translated words or languages | `app/languages/README.md` |
| Use Redis, RabbitMQ, AWS S3, BigQuery, or the Geocoder | `app/core/README.md` and `app/views/docs/README.md` |
| Change how the application starts (`public/index.php`, `app/init.php`) | `app/README.md` |
| Change the framework itself | `app/core/README.md` |
| Change a documentation page | `app/views/docs/README.md` |

## Commands

Run these in the project root.

| Purpose | Command |
| --- | --- |
| Start the site at http://localhost | `docker compose up -d` |
| Install the PHP libraries (first time only) | `docker compose exec php composer install` |
| Check a PHP file for syntax errors | `docker compose exec php php -l app/controllers/Home.php` |
| Read the PHP error log | `docker compose logs php` |

There are no automated tests. Check a change by opening the pages it affects.

## Composer Packages

The "Composer Packages" table in the root `README.md` lists each package, what uses it, and whether it can be removed.

- Before you add a package, check that table for one that already does the job.
- When you add or remove a package, update that table in the same change.

## Always

- Build new features in `app/controllers/`, `app/models/`, and `app/views/`. Change `app/core/` only when the task requires it.
- Name Models in the singular (`User`) and Controllers in the plural (`Users`), with the file and class names identical.
- Pass values to queries as bound parameters, and escape them with `htmlspecialchars()` in Views.
- Update the folder's README, and the matching page in `app/views/docs/`, when behavior changes.

## Never, Unless the User Asks

- Open `/setup/migrateUp` or `/setup/migrateDown`. They delete database tables at once.
- Write a password, key, or token in a file that is saved in the repository, or display the contents of `.env`.
- Edit `vendor/` or `data/`. Composer and MySQL manage them.
