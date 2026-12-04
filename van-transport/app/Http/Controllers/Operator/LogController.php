<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function index(Request $request, ActivityLogService $activityLog): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $type = (string) $request->query('type', '');
        if (! in_array($type, ['changes', 'views'], true)) {
            $type = '';
        }

        $search = trim((string) $request->query('q', ''));

        $logs = $activityLog->query(
            actorRole: null,
            terminalId: $terminal->id,
            activityType: $type !== '' ? $type : null,
            search: $search,
            limit: 200,
        );

        return view('operator.logs.index', [
            'terminal' => $terminal,
            'logs' => $logs,
            'selectedType' => $type,
            'search' => $search,
        ]);
    }
}
