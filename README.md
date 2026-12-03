# Tylax — PHP Mini MVC Framework

A small, educational PHP MVC framework inspired by Laravel and built on top of
[Pecee SimpleRouter](https://github.com/skipperbent/simple-php-router), `vlucas/phpdotenv`, and PDO.

The project ships with a demo: portfolio listing, creation, and detail pages, plus a registration
form that exercises routing, dependency injection, form requests, validation, and views.

---

## Requirements

| Requirement | Version / notes                                                                     |
| ----------- | ----------------------------------------------------------------------------------- |
| PHP         | 8.1 or newer (`mixed`, array unpacking, `str_starts_with`)                          |
| Composer    | 2.x                                                                                 |
| Database    | MySQL 5.7+ / MariaDB (an SQLite block exists in the config but is not wired up yet) |
| Web server  | Apache with `mod_rewrite`, Nginx, or the bundled PHP development server             |

---

## Quick start

1. **Install dependencies** (skip if `vendor/` is already present):

   ```bash
   composer install
   ```

2. **Create your environment file**:

   ```bash
   cp .env.example .env
   ```

   On Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

3. **Configure the database** in `.env` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, ...).
4. **Create the database and tables** (see [Database setup](#database-setup)).
5. **Start the development server**:

   ```bash
   php serve
   # or choose another port
   php serve 8080
   ```

   The script serves the `public/` directory, so the app is available at
   <http://127.0.0.1:8000>. You can also point Apache/XAMPP at this folder; the
   included `.htaccess` forwards requests to `public/`.

6. Open <http://127.0.0.1:8000/portfolios> to see the demo.

---

## Environment variables

| Key             | Default                 | Purpose                                                                 |
| --------------- | ----------------------- | ----------------------------------------------------------------------- |
| `APP_ENV`       | `production`            | `local` displays detailed errors; the bundled `.env` sets it to `local` |
| `APP_URL`       | `http://127.0.0.1:8000` | Base URL used by `asset_url()`                                          |
| `DB_CONNECTION` | `mysql`                 | Connection name in `config/database.php`                                |
| `DB_HOST`       | `localhost`             | Database host                                                           |
| `DB_PORT`       | `3306`                  | Database port                                                           |
| `DB_NAME`       | `learning`              | Database name                                                           |
| `DB_USER`       | `root`                  | Database user                                                           |
| `DB_PASS`       | _(empty)_               | Database password                                                       |
| `DB_CHARSET`    | `utf8mb4`               | Connection charset                                                      |
| `LOG_LEVEL`     | `info`                  | Minimum level written to the log (`debug` ... `emergency`)              |
| `FORCE_HTTPS`   | `false`                 | Reserved; not enforced yet                                              |

`bootstrap/app.php` stops immediately if `.env` is missing or lacks `DB_HOST`, `DB_NAME`, or `DB_USER`.

---

## Database setup

The demo expects a `portfolios` table and, for authentication, a `users` table.

```sql
CREATE DATABASE IF NOT EXISTS `learning`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `learning`;

CREATE TABLE `portfolios` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `context` TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
```

Connection settings live in `config/database.php`. A `sqlite` connection block is present,
but `Database` currently always uses the MySQL/MariaDB settings, so that is required out of the box.

---

## Project structure

```text
tylax/
├── app/
│   ├── Controllers/          # Application controllers
│   ├── Models/               # Active Record models
│   ├── Requests/             # Form request validation classes
│   └── Helpers/helpers.php   # Application helper functions
├── bootstrap/app.php         # Environment, constants, error handling, app boot
├── config/database.php       # Database configuration
├── core/                     # Framework source (namespace MiniMVC\Core)
│   ├── Database/             # PDO connection + Model
│   ├── Exceptions/           # ValidationException
│   ├── Helpers/helpers.php   # view() and asset_url()
│   ├── Http/                 # Controller, Request, FormRequest, class loader
│   ├── Support/              # Container, Config, Logger, Validator
│   └── Application.php       # Framework kernel
├── public/                   # Web root (index.php, assets, .htaccess)
├── resources/views/          # PHP view templates
├── routes/web.php            # Route definitions
├── storage/logs/             # Daily application logs
├── .env.example
├── composer.json
└── serve                     # PHP development-server helper
```

---

## Routing

Routes are declared in `routes/web.php` using the SimpleRouter facade:

```php
use App\Controllers\PortfolioController;
use Pecee\SimpleRouter\SimpleRouter as Route;

Route::get('/', fn () => 'Welcome!');

Route::get('/portfolios', [PortfolioController::class, 'index']);
Route::post('/portfolios/store', [PortfolioController::class, 'store'])->name('portfolios.store');
Route::get('/portfolios/{id}', [PortfolioController::class, 'show'])->name('portfolios.show');
```

### Registered routes

| Method | URI                  | Handler                      | Name               |
| ------ | -------------------- | ---------------------------- | ------------------ |
| GET    | `/`                  | Closure                      | -                  |
| GET    | `/portfolios`        | `PortfolioController@index`  | -                  |
| GET    | `/portfolios/create` | `PortfolioController@create` | -                  |
| POST   | `/portfolios/store`  | `PortfolioController@store`  | `portfolios.store` |
| GET    | `/portfolios/{id}`   | `PortfolioController@show`   | `portfolios.show`  |
| GET    | `/register`          | `AuthController@register`    | `auth.register`    |
| POST   | `/register`          | `AuthController@store`       | `auth.store`       |

Generate URLs from route names with the router helper:

```php
<form action="<?= url('portfolios.store') ?>" method="POST">
```

Route parameters are passed to the controller method by name:

```php
Route::get('/portfolios/{id}', [PortfolioController::class, 'show']);

public function show(int $id) { /* ... */ }
```

---

## Controllers and dependency injection

Controllers extend `MiniMVC\Core\Http\Controller` and are resolved through the service
container, so type-hinted dependencies are injected automatically:

```php
namespace App\Controllers;

use MiniMVC\Core\Http\Controller;
use MiniMVC\Core\Http\Request;

class ExampleController extends Controller
{
    public function store(Request $request)
    {
        $name = $request->string('name');
        return $this->jsonResponse(['name' => $name], 201);
    }
}
```

`Controller` provides `jsonResponse()`, `redirect()`, and `back()`.

---

## Requests and validation

`MiniMVC\Core\Http\Request` exposes the usual helpers:

`all()`, `input()`, `only()`, `except()`, `hasFile()`, `file()`, `method()`, `int()`, `float()`,
`bool()`, `string()`, `header()`, `bearerToken()`, `isMethod()`, `isGet()`, `isPost()`,
`isPut()`, `isDelete()`, `isAjax()`, `isJson()`, `validate()`, `expectsJson()`, and `wantsJson()`.

Declare reusable validation with a form request:

```php
namespace App\Requests;

use MiniMVC\Core\Http\FormRequest;

class UserRegistrationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'     => 'required|min:3',
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ];
    }
}
```

Then type-hint it in the controller; validation runs before the method body:

```php
public function store(UserRegistrationRequest $request)
{
    $data = $request->all();
}
```

Supported rules: `required`, `email`, `min:n`, and `max:n` (pipe-separated).

On failure, a validation exception is raised. JSON requests are designed to receive a
`422` response containing a `message` and an `errors` object.

---

## Models (Active Record)

Models extend `MiniMVC\Core\Database\Model` and declare a table plus mass-assignable fields:

```php
namespace App\Models;

use MiniMVC\Core\Database\Model;

class Portfolio extends Model
{
    protected $table = 'portfolios';
    protected $fillable = ['title', 'context'];
}
```

Available operations:

```php
$portfolio = new Portfolio();

$portfolio->title   = 'My work';
$portfolio->context = 'Description';
$portfolio->save();              // INSERT (or UPDATE when the record exists)

$portfolio->create([            // mass-assignment guarded by $fillable
    'title'   => 'Another',
    'context' => 'Example',
]);

$all     = $portfolio->all();    // array of model instances
$one     = $portfolio->find(1);  // model instance or null
$portfolio->update(['title' => 'Updated']);
$portfolio->delete();
```

---

## Views and helpers

Render a view from a controller:

```php
return view('portfolios.index', compact('portfolios'));
```

`view()` resolves dot notation to `resources/views/portfolios/index.php` and extracts the
data array into local variables.

| Helper                    | Description                                     |
| ------------------------- | ----------------------------------------------- |
| `view($path, $data = [])` | Render a PHP view file                          |
| `asset_url($path = '')`   | Build a URL from `APP_URL`                      |
| `url($name, ...)`         | Generate a URL for a named route (SimpleRouter) |
| `redirect($url)`          | Redirect the response (SimpleRouter)            |
| `response()`              | Access the response object (SimpleRouter)       |

---

## Error handling and logging

- In `APP_ENV=local`, errors are displayed; otherwise they are hidden behind a generic response.
- `storage/logs/app-YYYY-MM-DD.log` receives errors and warnings via `MiniMVC\Core\Support\Logger`.
- To customize the production error page, create `resources/views/errors/500.php`.

---

## Troubleshooting

| Symptom                                             | Fix                                                                                 |
| --------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `Critical Error: .env file is missing or corrupted` | Copy `.env.example` to `.env` and fill in the database values                       |
| `SQLSTATE[HY000] [2002] ... refused`                | Start MySQL/MariaDB and verify `DB_HOST`, `DB_PORT`, and credentials                |
| 404 for every route except `/`                      | Enable `mod_rewrite` or use `php serve`, which serves `public/` directly            |
| `View file not found`                               | Check the path relative to `resources/views` (dots and slashes are interchangeable) |
| `url()` cannot find a route                         | Make sure the route has `->name('...')` and use that exact name                     |
| Blank page / 500                                    | Inspect `storage/logs/app-*.log` and set `APP_ENV=local` while debugging            |

---

## Notes

- The authentication example is a scaffold: `AuthController@store` currently dumps the
  validated input instead of persisting a user, and the login view is not routed yet.
- There are no migrations or test suites in this project; create the schema manually as shown above.
