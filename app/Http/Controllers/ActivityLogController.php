<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $isSuper = systemControl()->isSuperAdmin(Auth::user());

        $logs = $this->filteredQuery($request, $isSuper)
            ->with('user')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $users = User::select('id', 'name')
            ->when(! $isSuper, fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->where('name', 'superadmin')))
            ->orderBy('name')
            ->get();

        $actions = $this->baseVisibleQuery($isSuper)->select('action')->distinct()->pluck('action');

        return view('activity_logs.index', compact('logs', 'users', 'actions'));
    }

    public function export(Request $request)
    {
        $isSuper = systemControl()->isSuperAdmin(Auth::user());
        $logs = $this->filteredQuery($request, $isSuper)->with('user')->latest()->get();

        $rows = $logs->map(fn (ActivityLog $log) => [
            $log->id,
            $log->created_at?->format('Y-m-d H:i:s') ?? '',
            $log->user->name ?? 'System',
            $log->action,
            $log->model_type ?? '',
            $log->model_id ?? '',
            $log->description ?? '',
        ]);

        return CsvExporter::download(
            'activity-logs-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Date', 'User', 'Action', 'Model', 'Model ID', 'Description'],
            $rows
        );
    }

    private function baseVisibleQuery(bool $isSuper)
    {
        $query = ActivityLog::query();

        if (! $isSuper) {
            $query->whereDoesntHave('user.roles', fn ($r) => $r->where('name', 'superadmin'))
                ->where(function ($q) {
                    $q->whereNull('model_type')
                        ->orWhereNotIn('model_type', [
                            'SystemPlan',
                            'SystemPlanPayment',
                            \App\Models\SystemPlan::class,
                            \App\Models\SystemPlanPayment::class,
                        ]);
                });
        }

        return $query;
    }

    private function filteredQuery(Request $request, bool $isSuper)
    {
        $query = $this->baseVisibleQuery($isSuper);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('model_type')) {
            $like = '%' . addcslashes((string) $request->model_type, '%_\\') . '%';
            $query->where('model_type', 'like', $like);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->start_date, $request->end_date . ' 23:59:59']);
        }

        return $query;
    }
}
