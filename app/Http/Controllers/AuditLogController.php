<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);
        $logs = AuditLog::query()->with('user')->latest('id');
        if ($action = trim((string) $request->query('action'))) {
            $logs->where('action', 'like', '%'.$action.'%');
        }

        return view('audit.index', ['logs' => $logs->paginate(40)->withQueryString()]);
    }
}
