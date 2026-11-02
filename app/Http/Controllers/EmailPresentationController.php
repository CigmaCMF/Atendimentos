<?php

namespace App\Http\Controllers;

use App\Models\EmailSignature;
use App\Models\EmailTemplate;
use App\Models\RequestNotification;
use App\Services\EmailPresentationService;
use App\Services\EmailTemplateService;
use App\Services\TestMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class EmailPresentationController extends Controller
{
    public function __construct(private EmailPresentationService $presentation, private EmailTemplateService $templates) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);

        return response()->json($this->presentation->settings() + [
            'signatures' => EmailSignature::query()->orderBy('name')->get(),
            'default_body' => EmailPresentationService::DEFAULT_SIGNATURE,
            'test_recipient' => config('mail.test_recipient') ?: $request->user()->email,
        ]);
    }

    private function layoutRules(): array
    {
        return [
            'layout' => ['required', 'array:default_signature_id,table_width,font_size,cell_padding,title,duration_heading,individual_heading,company_heading'],
            'layout.default_signature_id' => ['present', 'nullable', 'integer', Rule::exists('email_signatures', 'id')->whereNull('deleted_at')],
            'layout.table_width' => ['required', 'integer', 'between:240,640'],
            'layout.font_size' => ['required', 'integer', 'between:10,18'],
            'layout.cell_padding' => ['required', 'integer', 'between:2,12'],
            'layout.title' => ['present', 'nullable', 'string', 'max:100'],
            ...collect(['duration_heading', 'individual_heading', 'company_heading'])->mapWithKeys(fn (string $key): array => ['layout.'.$key => ['required', 'string', 'max:100']])->all(),
        ];
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate($this->layoutRules() + ['row_version' => ['required', 'integer', 'min:0']]);
        DB::transaction(function () use ($request, $data): void {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            abort_if($data['layout']['default_signature_id'] !== null && ! EmailSignature::query()->whereKey($data['layout']['default_signature_id'])->exists(), 422, 'A assinatura já não está disponível.');
            $old = DB::table('application_settings')->where('key', 'email_presentation')->first();
            abort_if((int) ($old?->row_version ?? 0) !== (int) $data['row_version'], 409, 'A configuração foi alterada. Recarregue a página.');
            DB::table('application_settings')->updateOrInsert(['key' => 'email_presentation'], ['value' => json_encode($data['layout'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => $data['row_version'] + 1, 'updated_by_user_id' => $request->user()->id, 'created_at' => $old?->created_at ?? now(), 'updated_at' => now()]);
            $this->audit($request, 'email_presentation.updated');
        });

        return response()->json($this->presentation->settings());
    }

    public function saveSignature(Request $request, ?EmailSignature $signature = null): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'body' => ['required', 'string', 'max:20000'],
            'image_width' => ['required', 'integer', 'between:100,640'],
            'row_version' => [$signature?->exists ? 'required' : 'sometimes', 'integer', 'min:1'],
            'image' => ['sometimes', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ]);
        $body = $this->templates->sanitize($data['body']);
        abort_if(trim(strip_tags($body)) === '', 422, 'A assinatura deve conter texto.');
        $path = $request->hasFile('image') ? $request->file('image')->store('email-signatures', 'local') : null;
        abort_if($path === false, 500, 'Não foi possível guardar a imagem.');
        try {
            $saved = DB::transaction(function () use ($signature, $request, $data, $body, $path): EmailSignature {
                $current = $signature?->exists ? EmailSignature::query()->lockForUpdate()->findOrFail($signature->id) : new EmailSignature;
                abort_if($current->exists && $current->row_version !== (int) $data['row_version'], 409, 'A assinatura foi alterada. Recarregue a página.');
                $current->fill(['name' => $data['name'], 'body' => $body, 'image_width' => $data['image_width'], 'row_version' => ($current->row_version ?? 0) + 1, 'updated_by_user_id' => $request->user()->id]);
                if ($path !== null) {
                    $current->image_path = $path;
                }
                $current->save();
                $this->audit($request, 'email_signature.saved', ['signature_id' => $current->id, 'version' => $current->row_version]);

                return $current;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return response()->json(['data' => $saved]);
    }

    public function destroySignature(Request $request, EmailSignature $signature): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate(['row_version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $signature, $data): void {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            $current = EmailSignature::query()->lockForUpdate()->findOrFail($signature->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'A assinatura foi alterada. Recarregue a página.');
            abort_if((int) $this->presentation->settings()['layout']['default_signature_id'] === $current->id || EmailTemplate::query()->where('email_signature_id', $current->id)->exists(), 422, 'Escolha outra assinatura nos modelos e na configuração predefinida antes de eliminar.');
            $current->delete();
            $this->audit($request, 'email_signature.deleted', ['signature_id' => $current->id]);
        });

        return response()->json(['deleted' => true]);
    }

    private function previewData(Request $request): array
    {
        $data = $request->validate(['section' => ['required', Rule::in(['prices', 'signature'])]]);
        if ($data['section'] === 'prices') {
            $validated = $request->validate($this->layoutRules());
            $signature = $this->presentation->signature($validated['layout']['default_signature_id']);
            $body = $this->presentation->prices($validated['layout']);
        } else {
            $validated = $request->validate(['signature_id' => ['nullable', 'integer', Rule::exists('email_signatures', 'id')->whereNull('deleted_at')], 'body' => ['required', 'string', 'max:20000'], 'image_width' => ['required', 'integer', 'between:100,640']]);
            $signature = $this->presentation->signature($validated['signature_id'] ?? null);
            $signature['body'] = $this->templates->sanitize($validated['body']);
            if (empty($validated['signature_id'])) {
                $signature['image_path'] = null;
            }
            $signature['image_width'] = (int) $validated['image_width'];
            $body = '<p>Mensagem de exemplo para validar a assinatura.</p>';
        }

        return ['subject' => '[TESTE CIGMA] '.($data['section'] === 'prices' ? 'Tabela de preços' : 'Assinatura'), 'body' => $body, 'signature' => $signature];
    }

    public function preview(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $this->previewData($request);

        return response()->json(['data' => ['html' => view('emails.request-notification', ['notification' => new RequestNotification(['subject' => $data['subject'], 'body' => $data['body']]), 'signature' => $data['signature'], 'preview' => true, 'signatureImage' => $this->presentation->previewImage($data['signature'])])->render(), 'valid' => true]]);
    }

    public function testSend(Request $request, TestMailService $mail): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $recipient = $request->validate(['recipient' => ['required', 'string', 'email:rfc', 'max:255', 'not_regex:/[\r\n]/']])['recipient'];
        $data = $this->previewData($request);
        $id = $mail->queue($recipient, $data['subject'], $data['body'], $data['signature']);
        $this->audit($request, 'email_presentation.test_queued', ['job_id' => $id, 'recipient' => $recipient, 'section' => $request->input('section')]);

        return response()->json(['data' => ['job_id' => $id, 'recipient' => $recipient]], 202);
    }

    private function audit(Request $request, string $action, array $metadata = []): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => $action, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
