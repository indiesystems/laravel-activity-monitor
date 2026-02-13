<?php

namespace IndieSystems\ActivityMonitor\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Spatie\Activitylog\Facades\CauserResolver;

/**
 * Middleware that auto-sets the activity log causer (actor) for every request.
 *
 * Register in your HTTP kernel or route middleware:
 *   'activity-monitor' => \IndieSystems\ActivityMonitor\Http\Middleware\ActivityMonitor::class,
 *
 * Then apply to routes:
 *   Route::middleware('activity-monitor')->group(...)
 *
 * Or add to the 'web' middleware group in your Kernel.
 */
class ActivityMonitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $resolver = config('activity-monitor.causer_resolver');

        if (is_callable($resolver)) {
            $causer = $resolver($request);
        } else {
            $causer = auth()->user();
        }

        if ($causer) {
            CauserResolver::setCauser($causer);
        }

        return $next($request);
    }
}
