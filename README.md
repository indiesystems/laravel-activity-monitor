# Laravel Activity Monitor

A comprehensive activity monitoring and security audit layer for Laravel, built on top of `spatie/laravel-activitylog`.

## Features

- Drop-in model activity logging with sensible defaults (fillable-only, dirty-only, sensitive field exclusion)
- Automatic authentication event logging (login, logout, failed, password reset)
- Optional Sanctum token lifecycle logging (created, deleted)
- Causer-resolver middleware for automatic actor attribution
- Admin UI with filtering, sorting, old/new diff, and raw JSON view
- Optional multi-tenant support (stancl/tenancy compatible)
- Gate-based authorization for admin routes

## Installation

```bash
composer require indiesystems/laravel-activity-monitor
php artisan activity-monitor:install
```

The install command checks dependencies, publishes config, runs migrations, and detects optional packages.

Options:
- `--tenant` — Hint that you want multi-tenant support
- `--no-migration` — Skip running migrations
- `--no-config` — Skip publishing config

## Requirements

- PHP >= 8.1
- Laravel 10, 11, or 12
- `spatie/laravel-activitylog ^4.7`

Optional:
- `laravel/sanctum` — for token activity logging
- `stancl/tenancy` — for multi-tenant support

## Usage

### Model Activity Logging

Add the trait to any Eloquent model:

```php
use IndieSystems\ActivityMonitor\Traits\MonitorsActivity;

class Order extends Model
{
    use MonitorsActivity;

    // Optional: exclude additional fields per model
    protected array $activitylogExcept = ['internal_notes'];
}
```

All create, update, and delete events are automatically logged with old/new values.

### Authentication Logging

Enabled by default. Login, logout, failed login, and password reset events are logged automatically. Disable in config:

```php
'auth_logging' => ['enabled' => false],
```

### Token Logging

If `laravel/sanctum` is installed, token created/deleted events are logged automatically via an observer. Use the trait in controllers for manual logging:

```php
use IndieSystems\ActivityMonitor\Traits\LogsTokenActivity;

class TokenController extends Controller
{
    use LogsTokenActivity;

    public function store(Request $request)
    {
        $token = $user->createToken('api');
        $this->logTokenCreated($token->accessToken);
    }
}
```

### Middleware

Register the causer-resolver middleware for automatic actor attribution:

```php
// app/Http/Kernel.php → $middlewareGroups['web']
\IndieSystems\ActivityMonitor\Http\Middleware\ActivityMonitor::class,
```

### Admin UI

Visit `/activity-monitor` to see the activity dashboard with:

- Filterable by log name, event type, tenant, date range, and search
- Sortable columns
- Detail view with old/new value diff
- Collapsible raw JSON data

### Authorization

Restrict access via a gate in config:

```php
'routes' => [
    'gate' => 'view-activity-monitor',
],
```

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=activity-monitor-config
```

Key settings:

| Key | Default | Description |
|-----|---------|-------------|
| `tenant.enabled` | `false` | Enable multi-tenant tenant_id tracking |
| `auth_logging.enabled` | `true` | Auto-log auth events |
| `token_logging.enabled` | `true` | Auto-log Sanctum token CRUD |
| `sensitive_fields` | password, remember_token, 2FA | Fields excluded from diffs |
| `routes.enabled` | `true` | Register admin UI routes |
| `routes.prefix` | `activity-monitor` | URL prefix |
| `routes.middleware` | `['web', 'auth']` | Route middleware |
| `routes.gate` | `null` | Authorization gate name |
| `per_page` | `25` | Pagination size |
| `layout` | `layouts.app` | Blade layout for views |

## Multi-Tenant Support

Enable in config:

```php
'tenant' => [
    'enabled' => true,
    'resolver' => null, // uses stancl/tenancy tenant('id') by default
],
```

Custom resolver:

```php
'tenant' => [
    'enabled' => true,
    'resolver' => fn () => auth()->user()?->tenant_id,
],
```

## File Structure

```
src/
├── ActivityMonitorServiceProvider.php
├── Commands/
│   └── InstallActivityMonitor.php
├── config/
│   └── activity-monitor.php
├── database/
│   └── migrations/
├── Http/
│   ├── Controllers/
│   │   └── ActivityMonitorController.php
│   └── Middleware/
│       └── ActivityMonitor.php
├── Listeners/
│   └── LogAuthenticationEvents.php
├── Models/
│   └── Activity.php
├── Observers/
│   └── PersonalAccessTokenObserver.php
├── resources/
│   └── views/
│       └── activity-monitor/
│           ├── index.blade.php
│           └── show.blade.php
├── routes/
│   └── web.php
└── Traits/
    ├── MonitorsActivity.php
    └── LogsTokenActivity.php
```

## License

MIT
