# PromptPHP Controllers: Guide for AI Agents

Read this file before you add or change a Controller in `/app/controllers/`. A Controller receives a request, gets data from Models, and displays a View or returns JSON. Paths that begin with `/app/` or `/public/` are relative to the project root.

## Controllers in This Folder

| File | URL | Purpose |
| --- | --- | --- |
| `Home.php` | `/` | The home page |
| `Docs.php` | `/docs` | The documentation pages, with working examples of each feature |
| `Examples.php` | `/examples/passing_data` | A short example of passing data to a View. Copy it for a new page. |
| `Setup.php` | `/setup` | Creates and deletes the sample database tables. For local development only. |
| `api/ApiTemplate.php` | `/api/ApiTemplate/...` | Template for an API. Copy it for a new API. |

**Warning:** Opening `/setup/migrateUp` or `/setup/migrateDown` deletes the `users`, `logs`, and `sessions` tables at once. `/setup/phpinfo` and `/home/phpinfo` display passwords and keys. Do not open the first two without the user's approval. All four work only when the `ENVIRONMENT` constant in `/public/index.php` is `development`, so set it to `production` before you deploy the application.

## Rules for Every Controller

- Use a plural CamelCase name, and give the file and the class the same name: `Orders.php` contains `class Orders`. A Model named `Order` can then exist beside it. PHP cannot load a Controller and a Model with the same name.
- Keep the first line: `<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');`
- Extend `Controller`. Load the `view` Helper in the constructor if the Controller displays pages.
- Every public method can be called from a URL. Make every other method `private`.
- Put database queries in a Model, and HTML in a View.
- Load a Model in the method that uses it, not in the constructor. This avoids a database connection that other methods do not need.
- Declare parameter and return types.

## Adding a Page

This example assumes an `Order` Model with a `getOrder()` method that returns one record, or `false`.

```php
<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

class Orders extends Controller
{
    public function __construct()
    {
        $this->load_helper(['view']);
    }

    // URL: /orders/details/5
    public function details(int $id): void
    {
        $order = $this->model('Order')->getOrder($id);

        if ($order === false) {
            $this->notFound(); // Displays "Page not found" and stops.
        }

        $this->view('orders/details', ['order' => $order]);
    }
}
```

1. Create the Controller, the Model method, and the View `/app/views/orders/details.php`.
2. Open the page. No route is needed, because the URL maps to the Controller and the method.

- A name with several words is hyphenated in the URL: `SalesReports` is `/sales-reports`. Method names are not changed: `sales_total()` is `/sales-reports/sales_total`.
- A Controller in a sub-directory includes it in the URL: `/app/controllers/admin/Orders.php` is `/admin/orders`. Use a lowercase directory name.
- Do not use a language code, such as `fr`, as a Controller or directory name.

## Handling Input

- A URL without a required value, or with text for an `int` parameter, returns 404. Give a parameter a default value if the URL can leave it out.
- A `string` parameter receives the text from the URL unchanged. Check it before you use it.
- Check `$_SERVER['REQUEST_METHOD']` before you change data. Only change or delete data on a POST, PUT, or DELETE request, never on a link that a browser can simply open.
- Check every value from `$_GET` and `$_POST`, and pass it to a Model method as an argument.
- Do not pass all of `$_POST` as `$data` to a View. Use a named key: `['form' => $_POST]`.
- Escape values in the View with `htmlspecialchars()`.
- After you save a form, redirect: `header('Location: /orders'); exit;`

## Common Tasks

| Task | Code |
| --- | --- |
| Pass data to a View | `$this->view('orders/list', ['orders' => $orders]);` |
| Use sessions | `$this->model('Session');`, once per request and before any output |
| Show "Page not found" | `$this->notFound();` |
| Write a log record | `$this->model('Log')->addMessage('error', __FILE__, 'Orders::details::Not found');` |
| Use Redis or another plugin | `new RedisModel()`. See `/app/core/README.md`. |
| Link in the current language | `language_url('/orders')`, with the `language` Helper |

## Adding an API

1. Copy `api/ApiTemplate.php` to a new file in `/app/controllers/api/`, such as `SalesReport.php`, and rename the class to match. Its URL is `/api/sales-report/<method>`.
2. Give it its own token. Add an environment variable, read it in `/app/config/api.php`, and use it in `$validAuthTokens`.
3. Begin every public method with `$this->authenticateToken($this->validAuthTokens);`. A method without it is open to anyone.
4. Check the request method, and replace each `TODO` with calls to a Model.

- `jsonResponse()` sends the response and ends the script.
- `/app/views/docs/api.php` displays the template's code. If you change `ApiTemplate.php`, change that page too.

## Checklist Before You Finish

1. The file name and class name match exactly, including capital letters.
2. Only methods that a visitor may call are public.
3. Every method works when its URL values are missing or wrong.
4. No request can change data without the correct request method, and a login or token where one is needed.
5. The tables in this file match the code.
