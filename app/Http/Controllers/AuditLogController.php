<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        // Only Admin can view Audit Logs
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $query = AuditLog::with('user');

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($entity = $request->input('entity_type')) {
            $query->where('entity_type', $entity);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'LIKE', "%{$search}%")
                    ->orWhere('user_email', 'LIKE', "%{$search}%")
                    ->orWhere('action', 'LIKE', "%{$search}%");
            });
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $actions = AuditLog::select('action')->distinct()->pluck('action');
        $entities = AuditLog::select('entity_type')->distinct()->pluck('entity_type');

        return view('audit.index', compact('logs', 'actions', 'entities'));
    }
}
