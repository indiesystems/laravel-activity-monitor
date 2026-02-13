<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Activity Model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model used for activity logs. Override this to use your own
    | model that extends the package's Activity model.
    |
    */
    'activity_model' => IndieSystems\ActivityMonitor\Models\Activity::class,

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenant Support
    |--------------------------------------------------------------------------
    |
    | Enable this if you use stancl/tenancy or a similar multi-tenant package.
    | When enabled, a tenant_id column is automatically set on every activity.
    |
    | tenant_resolver: a callable that returns the current tenant ID or null.
    | Defaults to using stancl/tenancy's tenant('id') helper.
    |
    */
    'tenant' => [
        'enabled' => false,
        'resolver' => null, // callable or null for default stancl/tenancy resolver
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Logging
    |--------------------------------------------------------------------------
    |
    | Automatically log login, logout, failed login, and password reset events.
    |
    */
    'auth_logging' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Logging (requires laravel/sanctum)
    |--------------------------------------------------------------------------
    |
    | Automatically log Sanctum personal access token creation and deletion
    | via an Eloquent observer.
    |
    */
    'token_logging' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sensitive Fields
    |--------------------------------------------------------------------------
    |
    | Fields that should never be logged when using the MonitorsActivity trait.
    | These are excluded from old/new attribute diffs.
    |
    */
    'sensitive_fields' => [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ],

    /*
    |--------------------------------------------------------------------------
    | Timezone
    |--------------------------------------------------------------------------
    |
    | The timezone used when displaying activity timestamps.
    | Set to null to use the application default timezone.
    |
    */
    'timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Configure the activity monitor web routes.
    |
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'activity-monitor',
        'middleware' => ['web', 'auth'],
        'name_prefix' => 'activity-monitor.',
        'gate' => null, // Gate name to check (e.g. 'view-activity-monitor'). Null = no gate check.
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */
    'per_page' => 25,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | The blade layout that the activity monitor views extend.
    | The content is yielded to the 'content' section.
    |
    */
    'layout' => 'layouts.app',

    /*
    |--------------------------------------------------------------------------
    | Middleware - Causer Resolver
    |--------------------------------------------------------------------------
    |
    | The ActivityMonitor middleware auto-sets the "causer" (actor) for all
    | activity logs during a request. Register it in your HTTP kernel or
    | route middleware.
    |
    | causer_resolver: a callable that returns the Model to use as the causer.
    | Defaults to auth()->user().
    |
    */
    'causer_resolver' => null, // callable or null for auth()->user()

];
