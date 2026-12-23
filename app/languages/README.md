# PromptPHP Languages: Guide for AI Agents

Read this file before you add or change a dictionary in `/app/languages/`. These files hold the translated words that the application displays. The first segment of the URL selects the language: `/fr/docs` displays `/docs` with the French dictionary. Paths that begin with `/app/` are relative to the project root.

## Files

| File | Language | URL |
| --- | --- | --- |
| `en_lang.php` | English (the default) | `/en/...`, or no language segment |
| `fr_lang.php` | French | `/fr/...` |
| `es_lang.php` | Spanish | `/es/...` |

Related code:

- `/app/config/config.php` sets `$config['default_language']` and `$config['available_languages']`.
- `/app/core/App.php` reads the language from the URL and loads one dictionary, before the Controller runs.
- `/app/helpers/language.php` provides `language_url()`, which adds the current language to a link.
- `/app/views/docs/language.php` is the documentation page, at `/docs/language`.

## How It Works

1. `App.php` compares the first URL segment with `$config['available_languages']`. The match is case-sensitive, so `/FR/docs` does not work.
2. If it matches, that dictionary is loaded and the segment is removed from the URL. Otherwise, the default dictionary is loaded.
3. The dictionary defines one constant, `LANG`, which every Controller, Model, and View can use.
4. `App.php` also stores the language in a cookie named `language`, for `language_url()`. The cookie does not choose the language. Only the URL does.

A language code that is not available is treated as a Controller name, so `/xx/docs` returns the "Page not found" page with status 404.

## Using a Term

```php
<h1><?php echo LANG['Welcome']; ?></h1>
<a href="<?php echo language_url('/docs'); ?>"><?php echo LANG['Hello']; ?></a>
```

- `LANG` is loaded automatically. `language_url()` needs its Helper: `$this->load_helper(['language']);` in the Controller.
- Use `language_url()` for links between pages. A plain link such as `/docs` returns the visitor to the default language.
- A key that does not exist displays nothing and causes a PHP warning.

## Adding a Term

1. Add the key and its English text to `en_lang.php`.
2. Add the same key, in the same position, to every other `*_lang.php` file, with its translation.

- Use the English term as the key. Keys are case-sensitive.
- Translate whole phrases. Do not join separately translated words into a sentence, because word order differs between languages.
- Do not put HTML in a value. Keep the markup in the View.
- In a single-quoted value, write an apostrophe as `\'`, for example `'S\'inscrire'`.

## Adding a Language

This example adds German.

1. Copy `en_lang.php` to `de_lang.php`, and translate the values and the comment. The name is the lowercase language code, followed by `_lang.php`.
2. Add the code to `/app/config/config.php`: `$config['available_languages'] = ['en', 'fr', 'es', 'de'];`
3. Open `/de/docs/language` and check that the German dictionary is displayed.
4. Add the language to the table above, to `/app/views/docs/language.php`, and to the root `README.md`.

- Use the standard two-letter ISO 639-1 code, such as `es` for Spanish, because browsers and search engines recognize it.
- Do both steps 1 and 2. A code without a file displays the default language, and `App.php` writes a message to the PHP error log.
- Never delete the default language's file. Without it, `LANG` is undefined, and any page that uses it stops with a fatal error.
- Do not use a code that is also the name of a Controller or a directory in `/app/controllers/`, because the language takes the URL.

## Checklist Before You Finish

1. Every dictionary file has the same keys.
2. Every code in `$config['available_languages']` has a file here.
3. Files are saved as UTF-8 and keep the first line: `<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');`
4. This file and `/app/views/docs/language.php` match the code.
