<?php

namespace App\Http\Controllers;

use App\Services\ApiDocumentation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApiDocumentationController extends Controller
{
    public function show(ApiDocumentation $documentation): JsonResponse
    {
        return response()->json($documentation->document());
    }

    public function schema(Request $request): JsonResponse
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'api.inspection.schema', 'ip_address' => $request->ip(), 'metadata' => '{}', 'created_at' => now()]);
        $tables = [];
        foreach (['appointments', 'service_requests', 'request_notifications', 'notification_types', 'email_templates', 'sms_templates', 'documents'] as $table) {
            $tables[$table] = ['columns' => Schema::getColumns($table), 'foreign_keys' => Schema::getForeignKeys($table)];
        }

        return response()->json(['tables' => $tables])->header('Cache-Control', 'no-store');
    }
}
