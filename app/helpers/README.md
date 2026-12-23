# PromptPHP Helpers: Guide for AI Agents

Read this file before you add or change a Helper in `/app/helpers/`. A Helper is a PHP file of plain functions or constants, without a class, that Controllers and Views share. Each file here also has `AI GUIDANCE` comments. Paths that begin with `/app/` or `/public/` are relative to the project root.

## Helpers in This Folder

| File | Provides | Use |
| --- | --- | --- |
| `view.php` | `extend_view()`, `load_style()`, `load_script()` | Building pages. Every page of the framework needs it. |
| `language.php` | `language_url()` | Links that keep the current language |
| `globals.php` | `SOME_CONSTANT`, `getMyList()` (examples) | Constants and functions for the whole application |
| `debug.php` | `dd()` | Displaying a value while debugging |

## Loading a Helper

Helpers are not loaded automatically. Load the ones you need in the Controller's constructor:

```php
class Reports extends Controller
{
    public function __construct()
    {
        $this->load_helper(['view', 'language']);
    }
}
```

- Use the file name without `.php`. A name that does not exist throws a `RuntimeException`.
- Once loaded, the functions work in the Controller and in every View it loads. Call them by name, without `$this->`.
- Loading the same Helper twice is safe.
- `Call to undefined function extend_view()` means that the Controller did not load the `view` Helper.

## view.php

| Function | Result |
| --- | --- |
| `extend_view(['common/header'], $data)` | Includes `/app/views/common/header.php` |
| `load_style(['reset', 'main'])` | Adds `<link>` tags for `/public/css/reset.css` and `/public/css/main.css` |
| `load_script(['prism', 'main'])` | Adds `<script>` tags for `/public/js/prism.js` and `/public/js/main.js` |

- All three take a list, even for one file, and display their output directly. Do not use `echo`.
- Leave out the file extension.
- `extend_view()` requires `$data`. Pass `[]` if there is none. Each key becomes a variable in the included file.
- The keys `paths`, `path`, `fullPath`, and `data` do not become variables, because the function uses those names. Read them as `$data['path']`.
- In `$this->view()`, in `/app/core/Controller.php`, the same applies to the keys `view`, `viewFile`, and `data`.
- Do not pass a whole request, such as `$_POST`, as `$data`, because the visitor would choose the variable names. Pass named keys instead: `['form' => $_POST]`.
- Never take a file path from a request.
- A missing View file causes a warning in `extend_view()`, and the page continues. `$this->view()` throws a `RuntimeException` instead.
- Nothing is escaped automatically. Use `htmlspecialchars()` when you display text that came from a user.

A typical View:

```php
<!doctype html>
<html lang="en">
<head>
    <title>Reports</title>
    <?php load_style(['reset', 'main']); ?>
</head>
<body>
<?php extend_view(['common/header'], $data); ?>

<h1><?php echo htmlspecialchars($title); ?></h1>

<?php extend_view(['common/footer'], $data); ?>
<?php load_script(['main']); ?>
</body>
</html>
```

## language.php

- `language_url('/docs')` returns `/fr/docs` when the current language is French.
- Begin the path with `/`. If it is missing, it is added.
- Full addresses (`https://...`, `mailto:...`) and links on the same page (`#top`) are returned unchanged.
- Do not pass a link to a CSS, JavaScript, or image file, because those have no language.
- The translated words are in `/app/languages/`. See the README there.

## globals.php

- Load it with `$this->load_helper(['globals']);`, then use a constant by its name, such as `SOME_CONSTANT`.
- Do not store passwords or API keys here. Use environment variables, read in `/app/config/`.
- Return a value from each function, as the `getMyList()` example does, instead of changing a variable by reference.

## debug.php

- `dd($data)` displays a value and stops the script. `dd($data, false)` displays it and continues.
- `null`, `true`, `false`, and an empty string display as `NULL`, `true`, `false`, and `''`. Other values display without their data type, so use `var_dump()` when the type matters.
- Remove every `dd()` call before you finish.

## Adding a Helper

1. Create a lowercase file, such as `/app/helpers/format.php`. Begin it with `<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');`
2. Write plain functions with parameter and return types, and a comment that explains each one. Choose names that no other Helper or PHP function uses, because all function names are global.
3. Load it with `$this->load_helper(['format']);` in the Controllers that need it.
4. Add it to the table above.

Use a Helper for small tasks that several pages share, such as formatting a date. Put database queries in a Model, and request handling in a Controller.

## Checklist Before You Finish

1. The existing functions keep their names and arguments, because the Views depend on them.
2. Each Controller loads the Helpers that its Views use.
3. No `dd()` calls remain.
4. This file matches the code.
