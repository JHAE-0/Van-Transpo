<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function index(Request $request, ActivityLogService $activityLog): View
    {
        $role = (string) $request->query('role', '');
        if (! in_array($role, ['super_admin', 'operator'], true)) {
            $role = '';
        }

        $type = (string) $request->query('type', '');
        if (! in_array($type, ['changes', 'views'], true)) {
            $type = '';
        }

        $search = trim((string) $request->query('q', ''));

        $logs = $activityLog->query(
            actorRole: $role !== '' ? $role : null,
            terminalId: null,
            activityType: $type !== '' ? $type : null,
            search: $search,
            limit: 200,
        );

        return view('system.logs.index', [
            'logs' => $logs,
            'selectedRole' => $role,
            'selectedType' => $type,
            'search' => $search,
        ]);
    }
}
