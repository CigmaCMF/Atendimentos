<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEmailTemplateRequest;
use App\Models\EmailSignature;
use App\Models\EmailTemplate;
use App\Models\RequestNotification;
use App\Services\EmailPresentationService;
use App\Services\EmailTemplateService;
use App\Services\RequestNotificationService;
use App\Services\TestMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmailTemplateController extends Controller
{
    public function __construct(private EmailPresentationService $presentation) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);

        return response()->json(['data' => EmailTemplate::query()->orderBy('id')->get(), 'markers' => EmailTemplateService::MARKERS, 'signatures' => EmailSignature::query()->orderBy('name')->get(['id', 'name']), 'test_recipient' => config('mail.test_recipient') ?: $request->user()->email]);
    }

    public function testSend(Request $request, EmailTemplate $template, EmailTemplateService $templates, TestMailService $mail): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate([
            'recipient' => ['required', 'string', 'email:rfc', 'max:255', 'not_regex:/[\r\n]/'],
            'row_version' => ['required', 'integer', 'min:1'],
        ]);
        abort_if($template->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página antes de testar.');
        $rendered = $templates->renderSample($template->subject, $template->body);
        $id = $mail->queue($data['recipient'], '[TESTE CIGMA] '.$rendered['subject'], $rendered['body'], $this->presentation->signature($template->email_signature_id));
        DB::table('audit_logs')->insert([
            'actor_user_id' => $request->user()->id, 'action' => 'email_template.test_queued',
            'metadata' => json_encode(['template_id' => $template->id, 'version' => $template->row_version, 'recipient' => $data['recipient'], 'job_id' => $id]),
            'created_at' => now(),
        ]);

        return response()->json(['data' => ['job_id' => $id, 'recipient' => $data['recipient'], 'status' => 'queued']], 202);
    }

    public function update(UpdateEmailTemplateRequest $request, EmailTemplate $template, EmailTemplateService $templates): JsonResponse
    {
        $data = $request->validated();
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);
        abort_if(trim(strip_tags($data['body'])) === '', 422, 'O modelo deve conter texto.');
        DB::transaction(function () use ($template, $data, $request): void {
            $this->lockSignature($data['email_signature_id'] ?? null);
            $current = EmailTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página antes de guardar.');
            $current->update(['name' => $data['name'] ?? $current->name, 'event_type' => $data['event_type'] ?? $current->event_type, 'subject' => $data['subject'], 'body' => $data['body'], 'email_signature_id' => array_key_exists('email_signature_id', $data) ? $data['email_signature_id'] : $current->email_signature_id, 'row_version' => $current->row_version + 1, 'updated_by_user_id' => $request->user()->id]);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'email_template.updated', 'metadata' => json_encode(['template_id' => $current->id, 'version' => $current->row_version]), 'created_at' => now()]);
        });

        return response()->json(['data' => $template->fresh()]);
    }

    public function preview(Request $request, string $key, RequestNotificationService $notifications, EmailTemplateService $templates): JsonResponse
    {
        abort_unless($request->user()->active, 403);
        $data = $request->validate(['email_signature_id' => ['nullable', 'integer', Rule::exists('email_signatures', 'id')->whereNull('deleted_at')], 'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:40000']]);
        $rendered = $templates->render($notifications->appointment($key), $data['subject'], $data['body']);

        return response()->json(['data' => $rendered + ['html' => $this->previewHtml($rendered, $request->integer('email_signature_id') ?: null)]]);
    }

    public function templatePreview(Request $request, EmailTemplateService $templates): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate(['email_signature_id' => ['nullable', 'integer', Rule::exists('email_signatures', 'id')->whereNull('deleted_at')], 'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:40000']]);
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);

        return response()->json(['data' => ['html' => $this->previewHtml($templates->renderSample($data['subject'], $data['body']), $request->integer('email_signature_id') ?: null)]]);
    }

    public function store(UpdateEmailTemplateRequest $request, EmailTemplateService $templates): JsonResponse
    {
        $data = $request->validated();
        $templates->validateMarkers($data['subject'], false);
        $templates->validateMarkers($data['body']);
        $data['body'] = $templates->sanitize($data['body']);
        abort_if(trim(strip_tags($data['body'])) === '', 422, 'O modelo deve conter texto.');
        $template = DB::transaction(function () use ($request, $data): EmailTemplate {
            $this->lockSignature($data['email_signature_id'] ?? null);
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

    private function previewHtml(array $data, ?int $signatureId): string
    {
        $signature = $this->presentation->signature($signatureId);

        return view('emails.request-notification', ['notification' => new RequestNotification($data), 'signature' => $signature, 'signatureImage' => $this->presentation->previewImage($signature), 'preview' => true])->render();
    }

    private function lockSignature(?int $id): void
    {
        DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
        if ($id !== null) {
            abort_unless(EmailSignature::query()->whereKey($id)->exists(), 422, 'A assinatura já não está disponível.');
        }
    }
}
