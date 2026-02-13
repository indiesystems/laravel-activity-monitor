@extends(config('activity-monitor.layout', 'layouts.app'))
@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-history mr-2"></i>Activity #{{ $model->id }}</h1>
            </div>
            <div class="col-sm-6">
                <a href="{{ route(config('activity-monitor.routes.name_prefix', 'activity-monitor.') . 'index') }}" class="btn btn-default btn-sm float-right">
                    <i class="fas fa-arrow-left mr-1"></i>Back
                </a>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            {{-- Main Info --}}
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Activity Details</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0">
                            <tbody>
                                <tr>
                                    <th style="width: 30%">ID</th>
                                    <td>{{ $model->id }}</td>
                                </tr>
                                <tr>
                                    <th>Log</th>
                                    <td>
                                        <span class="badge badge-{{ $model->log_badge_class }}">
                                            {{ $model->log_name ?? 'default' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Event</th>
                                    <td><span class="badge badge-dark">{{ $model->event ?? '-' }}</span></td>
                                </tr>
                                <tr>
                                    <th>Description</th>
                                    <td>{{ $model->description }}</td>
                                </tr>
                                <tr>
                                    <th>Date</th>
                                    <td>{{ $model->display_date?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                </tr>
                                @if(config('activity-monitor.tenant.enabled') && $model->tenant_id)
                                <tr>
                                    <th>Tenant</th>
                                    <td><code>{{ $model->tenant_id }}</code></td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Actor & Subject --}}
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Actor & Subject</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0">
                            <tbody>
                                <tr>
                                    <th style="width: 30%">User</th>
                                    <td>
                                        @if($model->causer)
                                            <strong>{{ $model->causer->name ?? 'Unknown' }}</strong>
                                            <small class="text-muted">(#{{ $model->causer_id }})</small>
                                        @else
                                            <span class="text-muted">System</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Subject</th>
                                    <td>
                                        @if($model->subject_type)
                                            <code>{{ class_basename($model->subject_type) }}</code>
                                            <span class="text-muted">#{{ $model->subject_id }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @if($model->batch_uuid)
                                <tr>
                                    <th>Batch</th>
                                    <td><small><code>{{ $model->batch_uuid }}</code></small></td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @php
            $properties = $model->properties ? $model->properties->toArray() : [];
            $hasOldNew = isset($properties['old']) || isset($properties['attributes']);
        @endphp

        {{-- Changes (old vs new) --}}
        @if($hasOldNew)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Changes</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                        <tr>
                            <th style="width: 20%">Field</th>
                            <th style="width: 40%">Old Value</th>
                            <th style="width: 40%">New Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $oldValues = $properties['old'] ?? [];
                            $newValues = $properties['attributes'] ?? [];
                            $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
                        @endphp
                        @foreach($allKeys as $key)
                            <tr>
                                <td><strong>{{ $key }}</strong></td>
                                <td class="text-danger">
                                    @php $oldVal = $oldValues[$key] ?? null; @endphp
                                    @if(is_array($oldVal) || is_object($oldVal))
                                        <pre class="mb-0 small p-1" style="background:#212529;color:#fff;max-height:150px;overflow:auto;">{{ json_encode($oldVal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @elseif(is_bool($oldVal))
                                        {{ $oldVal ? 'true' : 'false' }}
                                    @elseif(is_null($oldVal))
                                        <span class="text-muted">null</span>
                                    @else
                                        {{ Str::limit((string)$oldVal, 100) }}
                                    @endif
                                </td>
                                <td class="text-success">
                                    @php $newVal = $newValues[$key] ?? null; @endphp
                                    @if(is_array($newVal) || is_object($newVal))
                                        <pre class="mb-0 small p-1" style="background:#212529;color:#fff;max-height:150px;overflow:auto;">{{ json_encode($newVal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @elseif(is_bool($newVal))
                                        {{ $newVal ? 'true' : 'false' }}
                                    @elseif(is_null($newVal))
                                        <span class="text-muted">null</span>
                                    @else
                                        {{ Str::limit((string)$newVal, 100) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Additional Properties --}}
        @php
            $otherProps = collect($properties)->except(['old', 'attributes'])->toArray();
        @endphp
        @if(!empty($otherProps))
        <div class="card">
            <div class="card-header"><h3 class="card-title">Additional Data</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped table-sm mb-0">
                    <tbody>
                        @foreach($otherProps as $key => $value)
                            <tr>
                                <th style="width: 25%">{{ $key }}</th>
                                <td>
                                    @if(is_array($value) || is_object($value))
                                        <pre class="mb-0 small p-2" style="background:#212529;color:#fff;max-height:200px;overflow:auto;">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @elseif(is_bool($value))
                                        <span class="badge badge-{{ $value ? 'success' : 'secondary' }}">{{ $value ? 'true' : 'false' }}</span>
                                    @elseif(is_null($value))
                                        <span class="text-muted">null</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Raw JSON --}}
        @if($model->properties && $model->properties->count() > 0)
        <div class="card collapsed-card">
            <div class="card-header" role="button" data-card-widget="collapse">
                <h3 class="card-title">Raw JSON</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <pre class="mb-0" style="background:#212529;color:#fff;padding:1rem;border-radius:4px;"><code>{{ json_encode($model->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
            </div>
        </div>
        @endif
    </div>
</section>
@endsection
