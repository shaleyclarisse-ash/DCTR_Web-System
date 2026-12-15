<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    private function query(Request $request)
    {
        $filters = $request->validate(['user_id' => 'nullable|integer', 'action' => 'nullable|string|max:80', 'module' => 'nullable|string|max:40', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $query = DB::table('audit_logs')->orderByDesc('id');
        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        foreach (['module', 'action'] as $field) {
            if (isset($filters[$field])) {
                $query->whereRaw("LOWER({$field}) = LOWER(?)", [$filters[$field]]);
            }
        }
        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query;
    }

    public function index(Request $request)
    {
        return view('access.audit', ['rows' => $this->query($request)->paginate(40)->withQueryString()]);
    }

    public function export(Request $request)
    {
        $query = $this->query($request);
        Audit::record('exports', 'audit.export', 'audit_logs', null);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Timestamp (UTC)', 'User ID', 'Module', 'Action', 'Record type', 'Record ID', 'Changes'], ',', '"', '');
            foreach ($query->cursor() as $r) {
                fputcsv($out, [$r->id, $r->created_at, $r->user_id, $r->module, $r->action, $r->record_type, $r->record_id, $r->changes], ',', '"', '');
            }
            fclose($out);
        }, 'dctr-audit.csv', ['Content-Type' => 'text/csv']);
    }
}
