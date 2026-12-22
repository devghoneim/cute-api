# Cute API

Cute API lists the API routes registered in your Laravel application. Developers can mark an endpoint **Done**, see what changed since the last acknowledgment, and discuss bugs on the same page.

[Packagist](https://packagist.org/packages/devghoneim/cute-api) · [MIT license](LICENSE)

## Requirements

- PHP `^8.3` and Laravel `^12.0 || ^13.0`.
- A development database, working web sessions and Laravel package discovery.
- A trusted local, testing or staging environment. Anyone who can reach the enabled board can register and use it, including sending real requests with **Try it out**.

The interface ships with Blade, CSS and JavaScript. No npm install or frontend build is needed.

## Installation

### 1. Install from Packagist

Run this in the Laravel application's root directory, next to `artisan`.

```sh
composer require --dev devghoneim/cute-api
```

### 2. Enable the board

Add this line to the application's local `.env` before running migrations. The board is disabled by default.

```dotenv
CUTE_API_ENABLED=true
```

### 3. Prepare the database

Check the configured database and review pending migrations, including those from your application.

```sh
php artisan config:clear
php artisan route:clear
php artisan migrate:status
```

Then run the migrations and check that Laravel registered the board.

```sh
php artisan migrate
php artisan route:list --path=cute-api
```

The package loads its own migrations for `cute_api_users`, `cute_api_baselines` and `cute_api_feedback`. No migration publishing is required.

### 4. Open the board

Visit `/cute-api` on your running app. To start a local server, run `php artisan serve` and open [http://127.0.0.1:8000/cute-api](http://127.0.0.1:8000/cute-api). Choose **Create account** and sign in with your own developer account.

### Optional configuration

The default settings cover routes under `/api`. Publish the config only if you need to customize tabs, headers, endpoint titles or documented fields.

```sh
php artisan vendor:publish --tag=cute-api-config
```

Edit `config/cute-api.php` in the application. If you already published it, merge new settings manually to preserve your changes.

## Updating an existing project

Run a targeted update in the Laravel application. Composer uses the version constraint in the application's `composer.json`.

```sh
composer update devghoneim/cute-api
composer show devghoneim/cute-api
```

For example, `^0.1.2` allows `0.1.3`. If you pinned exactly `0.1.2`, run `composer require --dev "devghoneim/cute-api:~0.1.3"` to allow compatible patch releases. Commit the updated `composer.lock` in the application so teammates can run `composer install`.

**v0.1.3** fixes the dashboard error caused by duplicate route names. No new migrations or config changes are required when updating from v0.1.2. If the old view persists, run `php artisan view:clear` and reload the board.

## Registering routes in separate files

Cute API reads Laravel's route collection. A new file under `routes/` must be registered with Laravel. For example, in `bootstrap/app.php`, replace the existing `api` argument inside `withRouting()` with the following array. Keep your other routing arguments.

```php
api: [
    __DIR__.'/../routes/api.php',
    __DIR__.'/../routes/driver.php',
],
```

Register each file once. Laravel applies the API prefix to both files. A route in `routes/driver.php` could look like this.

```php
<?php

use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('driver/deliveries', [OrderController::class, 'deliveries'])
    ->name('driver.deliveries.index');
```

Run `php artisan route:list --path=api/driver` to check the route, then refresh the **Driver** tab. If the list is stale, run `php artisan route:clear`.

### Duplicate route names

If two endpoints in a tab have the same route name, the board marks both as **Conflict** and lists their paths. Tracking and discussion pause on those endpoints while other routes keep working.

Keep the original name on the original route. Give the new route a unique name, then refresh. For example, inside a group with `->name('dashboard.')` use these distinct names.

```php
Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('test', [OrderController::class, 'index'])->name('test.index');
```

The original route keeps its saved progress and comments. The new route appears as **New**.

## Developer accounts

Open /cute-api and choose Create account. Enter a display name, email and password (at least 15 characters and up to 72 bytes). Registration signs you in immediately. Return with your email and password at /cute-api/login. Cute API uses its own session guard and user table.

Anyone who can reach the enabled workspace can register, view and export the API, try requests and update shared progress. Display names and emails are self-reported. There is no approval step or identity verification. Keep the workspace on a trusted development network. Use HTTPS on staging and keep Laravel's web session and request forgery middleware enabled.

Developers sharing a database see the same progress within each tab. Done displays the name of the person who acknowledged the current version and the date and time in the application timezone. Comments and bug reports show the author's display name only. Repeated clicks do not replace the original acknowledgment.

## Route metadata

```php
// routes/api.php
Route::post('customer/login', [AuthController::class, 'login'])
    ->name('customer.auth.login');
```

In the contracts array of the published config, use the full unique route name including any group name prefix.

```php
'customer.auth.login' => [
    'title' => 'Customer login',
    'tabs' => ['customer', 'web'],
    'group' => 'Authentication',
    'headers' => ['X-Locale' => 'optional|string'],
    'request.phone' => 'required|string',
    'response.token' => 'string',
    'note' => 'Include the country code.',
],
```

Keep values as strings. Document header requirements only. Do not put secrets in contracts or discussions. The same endpoint can appear in multiple tabs with separate acknowledgments and feedback. Renaming the route or moving it to another tab starts a separate record. Unnamed routes use the exact method and URL label. The general tab retains the original key format.

The default prefix is api. Tab matching uses the first path segment after the prefix and version, then the route name. Configure tabs and match arrays for your naming conventions. Keep a general fallback. Override automatic grouping with group. Title and category edits do not reset Done.

## Coverage

- The board compares current route metadata and documented fields with each tab's last Done. It does not keep every release. Deleted routes disappear. Changed constraints are marked for review even when a change might be compatible.
- Typed controller FormRequests support a single literal return array in rules(). Dynamic rules, inline validation and responses need manual documentation. Explicit request fields override inferred rules. Middleware lists use the route declarations.
- Try it out sends real same-origin requests with cookies omitted. Use disposable data and test credentials. Requests can still trigger downstream effects. Only JSON and query strings are supported.
- Postman and OpenAPI exports are starting points. They assume a single base host, simple field types and flat keys. Optional path segments become required in OpenAPI. Full response schemas, auth flows and complex nested rules require review. Comments and test credentials are excluded.

## Production

Keep this package in require-dev only. Build a clean deployment with `composer install --no-dev --optimize-autoloader`. Do not copy local vendor, local environment files or cached manifests, routes and config into the build. Exclude the published config too if it contains development-only documentation. Rebuild caches in the target environment. Production never registers the board routes or migrations. Only local, testing and staging are allowed, and the flag must be enabled.

For accidental deployment, disable the flag, correct APP_ENV and redeploy a clean no-dev build. Verify /cute-api is unavailable and the package is absent. Existing cute_api_users, cute_api_baselines and cute_api_feedback tables remain until explicitly removed. Do not roll back unrelated migrations.

## Tests

With dependencies installed and PDO SQLite enabled, run

```powershell
php tests/smoke.php
php tests/smoke.php vendor/autoload.php production
node tests/try-it-out.mjs
```

The PHP checks use an in-memory database. The Node checks stub browser APIs and make no network requests.
