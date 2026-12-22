# Cute API

Local development preview for Laravel. No published release. The board lives at /cute-api.

Requires Laravel 13.48.0 or later in 13.x and PHP 8.3.38+, 8.4.29+, 8.5.14+ or 8.6.1+ within those branches. This baseline reflects the 17 December 2026 PHP security releases. Maintain patch updates and run `composer audit` on the host project's installed dependencies. Version constraints alone are not a security guarantee.

The UI ships as Blade, CSS and plain JavaScript. No npm installation, frontend build, CDN or host asset pipeline is required.

## Development setup

In a disposable Laravel app with a development database, configure a local Composer path repository. Keep machine-specific paths out of shared deployment configuration.

```powershell
composer config repositories.cute-api path E:/projects/packages/cute-api
composer require --dev devghoneim/cute-api:@dev
php artisan vendor:publish --tag=cute-api-config
```

If you already published the first preview's config, merge the new keys from config/cute-api.php. Set CUTE_API_ENABLED=true in the local .env before running migrations. Clear cached config and routes in the development environment. Review all pending migrations with `php artisan migrate --pretend` before `php artisan migrate`.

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
- Firebase notifications are deferred.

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
