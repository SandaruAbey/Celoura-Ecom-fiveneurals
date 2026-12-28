@push('title')
    Activity Logs
@endpush
<x-app-layout>
    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Activity Logs</h1>
                <p class="ad-page-sub">Track actions and system events performed across the store.</p>
            </div>
            <div class="ad-page-actions">
                <a class="btn btn-secondary" href="{{ route('activity.logs.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
            </div>
        </header>

        <div class="card ad-panel">
            <div class="card-body p-0">
                <form method="GET" action="{{ route('activity.logs') }}" class="mb-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-md-3">
                            <label for="user_id" class="form-label">Filter by User:</label>
                            <select name="user_id" class="form-select">
                                <option value="">All Users</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}"
                                        {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-2">
                            <label for="action" class="form-label">Filter by Action:</label>
                            <select name="action" class="form-select">
                                <option value="">All Actions</option>
                                @foreach ($actions as $action)
                                    <option value="{{ $action }}"
                                        {{ request('action') == $action ? 'selected' : '' }}>
                                        {{ ucfirst($action) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-3">
                            <label for="model_type" class="form-label">Filter by Model Type:</label>
                            <input type="text" name="model_type" class="form-control" value="{{ request('model_type') }}"
                                placeholder="Enter Model Type">
                        </div>

                        <div class="col-12 col-sm-6 col-md-4">
                            <label for="date_range" class="form-label">Filter by Date Range:</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="date" name="start_date" class="form-control"
                                        value="{{ request('start_date') }}">
                                </div>
                                <div class="col-6">
                                    <input type="date" name="end_date" class="form-control"
                                        value="{{ request('end_date') }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex align-items-center gap-2 justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="{{ route('activity.logs') }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table ad-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>Model Type</th>
                                <th>Model ID</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->user->name ?? 'System' }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($log->action) }}</span></td>
                                    <td class="text-wrap" style="max-width: 250px;">{{ $log->description }}</td>
                                    <td>{{ class_basename($log->model_type ?? $log->model ?? '') ?: '—' }}</td>
                                    <td>{{ $log->model_id == 0 ? 'N/A' : $log->model_id }}</td>
                                    <td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">No activity logs found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="ad-pager">
                        {{ $logs->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        if ($.fn.select2) {
            $('#select2Primary').select2({
                theme: 'classic'
            });
        } else {
            console.error("Select2 is not loaded");
        }
        $("#success-alert").fadeTo(5000, 500).slideUp(500, function() {
            $("#success-alert").slideUp(500);
        });
    </script>
</x-app-layout>
