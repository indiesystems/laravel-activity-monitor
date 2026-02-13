@extends(config('activity-monitor.layout', 'layouts.app'))
@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-history mr-2"></i>Activity Monitor</h1>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        {{-- Filters --}}
        <div class="card collapsed-card">
            <div class="card-header" role="button" data-card-widget="collapse">
                <h3 class="card-title">
                    <i class="fas fa-filter mr-1"></i> Filters
                    @if(collect($filters)->filter()->isNotEmpty())
                        <span class="badge badge-info ml-1">Active</span>
                    @endif
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route(config('activity-monitor.routes.name_prefix', 'activity-monitor.') . 'index') }}">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">Log Name</label>
                                <select name="log_name" class="form-control form-control-sm">
                                    <option value="">All</option>
                                    @foreach($filterOptions['logNames'] as $name)
                                        <option value="{{ $name }}" {{ $filters['log_name'] == $name ? 'selected' : '' }}>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">Event</label>
                                <select name="event" class="form-control form-control-sm">
                                    <option value="">All</option>
                                    @foreach($filterOptions['events'] as $event)
                                        <option value="{{ $event }}" {{ $filters['event'] == $event ? 'selected' : '' }}>
                                            {{ $event }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        @if($tenantEnabled)
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">Tenant</label>
                                <select name="tenant_id" class="form-control form-control-sm">
                                    <option value="">All</option>
                                    @foreach($filterOptions['tenants'] as $id => $name)
                                        <option value="{{ $id }}" {{ $filters['tenant_id'] == $id ? 'selected' : '' }}>
                                            {{ Str::limit($name ?? $id, 20) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        @endif
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">From</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">To</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="small">Search</label>
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Description or properties..." value="{{ $filters['search'] }}">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search mr-1"></i>Apply
                    </button>
                    <a href="{{ route(config('activity-monitor.routes.name_prefix', 'activity-monitor.') . 'index') }}" class="btn btn-default btn-sm">
                        <i class="fas fa-times mr-1"></i>Clear
                    </a>
                </form>
            </div>
        </div>

        {{-- Table --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                @php
                                    $currentSort = request('sort');
                                    $currentDir = request('dir', 'desc');
                                @endphp
                                @foreach(['id' => 'ID', 'log_name' => 'Log', 'event' => 'Event'] as $col => $label)
                                    <th>
                                        @if(in_array($col, $sortable))
                                            @php
                                                $nextDir = ($currentSort === $col && $currentDir === 'asc') ? 'desc' : 'asc';
                                            @endphp
                                            <a href="{{ request()->fullUrlWithQuery(['sort' => $col, 'dir' => $nextDir]) }}" class="text-dark">
                                                {{ $label }}
                                                @if($currentSort === $col)
                                                    <i class="fas fa-sort-{{ $currentDir === 'asc' ? 'up' : 'down' }}"></i>
                                                @endif
                                            </a>
                                        @else
                                            {{ $label }}
                                        @endif
                                    </th>
                                @endforeach
                                @if($tenantEnabled)
                                    <th>Tenant</th>
                                @endif
                                <th>User</th>
                                <th>Description</th>
                                <th>Subject</th>
                                <th>
                                    @php
                                        $nextDir = ($currentSort === 'created_at' && $currentDir === 'asc') ? 'desc' : 'asc';
                                    @endphp
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => $nextDir]) }}" class="text-dark">
                                        Date
                                        @if($currentSort === 'created_at')
                                            <i class="fas fa-sort-{{ $currentDir === 'asc' ? 'up' : 'down' }}"></i>
                                        @endif
                                    </a>
                                </th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($collection as $activity)
                                <tr>
                                    <td>{{ $activity->id }}</td>
                                    <td>
                                        <span class="badge badge-{{ $activity->log_badge_class }}">
                                            {{ $activity->log_name ?? 'default' }}
                                        </span>
                                    </td>
                                    <td><span class="badge badge-dark">{{ $activity->event ?? '-' }}</span></td>
                                    @if($tenantEnabled)
                                        <td>
                                            <small class="text-muted">{{ $activity->tenant_id ? Str::limit($activity->tenant_id, 10) : 'central' }}</small>
                                        </td>
                                    @endif
                                    <td>{{ $activity->causer_name }}</td>
                                    <td>{{ Str::limit($activity->description, 40) }}</td>
                                    <td>
                                        @if($activity->subject_type)
                                            <code>{{ class_basename($activity->subject_type) }}</code>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $activity->display_date?->format('d/m/Y H:i') }}</small></td>
                                    <td>
                                        <a href="{{ route(config('activity-monitor.routes.name_prefix', 'activity-monitor.') . 'show', $activity->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $tenantEnabled ? 9 : 8 }}" class="text-center text-muted py-4">
                                        <i class="fas fa-history fa-3x mb-3 d-block"></i>
                                        No activities found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($collection->hasPages())
                <div class="card-footer clearfix">
                    {{ $collection->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
