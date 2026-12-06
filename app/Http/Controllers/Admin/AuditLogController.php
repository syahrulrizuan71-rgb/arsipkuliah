<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($sub) use ($prefix): void {
                    $sub->where('description', 'like', $prefix)
                        ->orWhere('action', 'like', $prefix)
                        ->orWhereHas('user', function ($u) use ($prefix): void {
                            $u->where('name', 'like', $prefix)
                                ->orWhere('email', 'like', $prefix);
                        });
                });
            })
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom), fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo), fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $availableActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'availableActions' => $availableActions,
            'filters' => [
                'q' => $search,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
