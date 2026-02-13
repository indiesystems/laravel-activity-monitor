<?php

namespace IndieSystems\ActivityMonitor\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ActivityMonitorController extends Controller
{
    /**
     * Display a paginated, filterable list of activities.
     */
    public function index(Request $request)
    {
        $modelClass = config('activity-monitor.activity_model', \IndieSystems\ActivityMonitor\Models\Activity::class);
        $query = $modelClass::query();

        // Sorting (whitelist to prevent SQL injection)
        $sortable = ['id', 'log_name', 'event', 'created_at'];
        if ($request->filled('sort') && in_array($request->input('sort'), $sortable)) {
            $query->orderBy($request->input('sort'), $request->input('dir', 'desc'));
        } else {
            $query->orderBy('created_at', 'DESC');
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

        $collection = $query->paginate(25)->withQueryString();

        // Build filter options
        $logNames = $modelClass::distinct()->pluck('log_name')->filter()->sort()->values();
        $events = $modelClass::distinct()->whereNotNull('event')->pluck('event')->sort()->values();

        $tenants = collect();
        if (config('activity-monitor.tenant.enabled')) {
            $tenantIds = $modelClass::distinct()->whereNotNull('tenant_id')->pluck('tenant_id');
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
        $activity = $modelClass::findOrFail($id);

        return view('activity-monitor::activity-monitor.show', [
            'model' => $activity,
        ]);
    }

    /**
     * Resolve tenant IDs to display names.
     * Override this method or bind a custom controller to customize tenant resolution.
     */
    protected function resolveTenantNames($tenantIds)
    {
        // Try stancl/tenancy Tenant model
        if (class_exists(\Stancl\Tenancy\Tenancy::class)) {
            $tenantModel = config('tenancy.tenant_model', \App\Models\Tenant::class);
            if (class_exists($tenantModel)) {
                return $tenantModel::whereIn('id', $tenantIds)->pluck('id', 'id');
            }
        }

        // Fallback: return IDs as both key and value
        return $tenantIds->mapWithKeys(fn ($id) => [$id => $id]);
    }
}
