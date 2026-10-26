<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Models\RequestNotification;
use App\Services\EmailTemplateService;
use App\Services\RequestNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);

        return response()->json(['data' => EmailTemplate::query()->orderBy('id')->get(), 'markers' => EmailTemplateService::MARKERS]);
    }

    public function update(UpdateEmailTemplateRequest $request, EmailTemplate $template, EmailTemplateService $templates): JsonResponse
    {
        $data = $request->validated();
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);
        abort_if(trim(strip_tags($data['body'])) === '', 422, 'O modelo deve conter texto.');
        DB::transaction(function () use ($template, $data, $request): void {
            $current = EmailTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página antes de guardar.');
            $current->update(['name' => $data['name'] ?? $current->name, 'event_type' => $data['event_type'] ?? $current->event_type, 'subject' => $data['subject'], 'body' => $data['body'], 'row_version' => $current->row_version + 1, 'updated_by_user_id' => $request->user()->id]);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'email_template.updated', 'metadata' => json_encode(['template_id' => $current->id, 'version' => $current->row_version]), 'created_at' => now()]);
        });

        return response()->json(['data' => $template->fresh()]);
    }

    public function preview(Request $request, string $key, RequestNotificationService $notifications, EmailTemplateService $templates): JsonResponse
    {
        abort_unless($request->user()->active, 403);
        $data = $request->validate(['subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:40000']]);
        $rendered = $templates->render($notifications->appointment($key), $data['subject'], $data['body']);

        return response()->json(['data' => $rendered + ['html' => view('emails.request-notification', ['notification' => new RequestNotification($rendered), 'preview' => true])->render()]]);
    }

    public function templatePreview(Request $request, EmailTemplateService $templates): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate(['subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:40000']]);
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);

        return response()->json(['data' => ['html' => view('emails.request-notification', ['notification' => new RequestNotification($data), 'preview' => true])->render()]]);
    }

    public function store(UpdateEmailTemplateRequest $request, EmailTemplateService $templates): JsonResponse
    {
        $data = $request->validated();
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);
        abort_if(trim(strip_tags($data['body'])) === '', 422, 'O modelo deve conter texto.');
        $template = DB::transaction(function () use ($request, $data): EmailTemplate {
            $template = EmailTemplate::query()->create([...$data, 'row_version' => 1, 'updated_by_user_id' => $request->user()->id]);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'email_template.created', 'metadata' => json_encode(['template_id' => $template->id]), 'created_at' => now()]);

            return $template;
        });

        return response()->json(['data' => $template], 201);
    }

    public function destroy(Request $request, EmailTemplate $template): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate(['row_version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $template, $data): void {
            $current = EmailTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página.');
            $current->delete();
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'email_template.deleted', 'metadata' => json_encode(['template_id' => $current->id, 'version' => $current->row_version]), 'created_at' => now()]);
        });

        return response()->json(['deleted' => true]);
    }
}
