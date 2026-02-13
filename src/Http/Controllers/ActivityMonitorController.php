<?php

namespace IndieSystems\ActivityMonitor\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class ActivityMonitorController extends Controller
{
    public function __construct()
    {
        $gate = config('activity-monitor.routes.gate');

        if ($gate) {
            $this->middleware(function ($request, $next) use ($gate) {
                if (Gate::denies($gate)) {
                    abort(403);
                }
                return $next($request);
            });
        }
    }

    /**
     * Display a paginated, filterable list of activities.
     */
    public function index(Request $request)
    {
        $modelClass = config('activity-monitor.activity_model', \IndieSystems\ActivityMonitor\Models\Activity::class);
        $query = $modelClass::with(['causer', 'subject']);

        // Sorting (whitelist column AND direction)
        $sortable = ['id', 'log_name', 'event', 'created_at'];
        $dir = in_array($request->input('dir'), ['asc', 'desc']) ? $request->input('dir') : 'desc';

        if ($request->filled('sort') && in_array($request->input('sort'), $sortable)) {
            $query->orderBy($request->input('sort'), $dir);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('properties', 'like', "%{$search}%");
            });
        }

        $perPage = config('activity-monitor.per_page', 25);
        $collection = $query->paginate($perPage)->withQueryString();

        // Build filter options from a lightweight query
        $logNames = $modelClass::query()->distinct()->pluck('log_name')->filter()->sort()->values();
        $events = $modelClass::query()->distinct()->whereNotNull('event')->pluck('event')->sort()->values();

        $tenants = collect();
        if (config('activity-monitor.tenant.enabled')) {
            $tenantIds = $modelClass::query()->distinct()->whereNotNull('tenant_id')->pluck('tenant_id');
            $tenants = $this->resolveTenantNames($tenantIds);
        }

        return view('activity-monitor::activity-monitor.index', [
            'collection' => $collection,
            'filters' => [
                'log_name' => $request->log_name,
                'tenant_id' => $request->tenant_id,
                'event' => $request->event,
                'date_from' => $request->date_from,
                'date_to' => $request->date_to,
                'search' => $request->search,
            ],
            'filterOptions' => [
                'logNames' => $logNames,
                'tenants' => $tenants,
                'events' => $events,
            ],
            'tenantEnabled' => config('activity-monitor.tenant.enabled', false),
            'sortable' => $sortable,
        ]);
    }

    /**
     * Display full details for a single activity.
     */
    public function show(int $id)
    {
        $modelClass = config('activity-monitor.activity_model', \IndieSystems\ActivityMonitor\Models\Activity::class);
        $activity = $modelClass::with(['causer', 'subject'])->findOrFail($id);

        return view('activity-monitor::activity-monitor.show', [
            'model' => $activity,
        ]);
    }

    /**
     * Resolve tenant IDs to display names.
     */
    protected function resolveTenantNames($tenantIds)
    {
        if (class_exists(\Stancl\Tenancy\Tenancy::class)) {
            $tenantModel = config('tenancy.tenant_model', \App\Models\Tenant::class);
            if (class_exists($tenantModel)) {
                return $tenantModel::whereIn('id', $tenantIds)->pluck('id', 'id');
            }
        }

        return $tenantIds->mapWithKeys(fn ($id) => [$id => $id]);
    }
}
