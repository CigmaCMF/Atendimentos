<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSmsTemplateRequest;
use App\Models\SmsTemplate;
use App\Services\NotificationTemplateRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);

        return response()->json(['data' => SmsTemplate::query()->orderBy('id')->get(), 'markers' => NotificationTemplateRenderer::MARKERS]);
    }

    public function store(SaveSmsTemplateRequest $request, NotificationTemplateRenderer $renderer): JsonResponse
    {
        $data = $request->validated();
        $renderer->validateMarkers($data['body']);
        abort_if(mb_strlen(mb_convert_encoding($data['body'], 'UTF-16LE', 'UTF-8'), '8bit') / 2 > 335, 422, 'O SMS não pode exceder 335 unidades UTF-16.');
        $template = DB::transaction(function () use ($data, $request): SmsTemplate {
            $template = SmsTemplate::query()->create([...$data, 'row_version' => 1, 'updated_by_user_id' => $request->user()->id]);
            $this->audit($request, $template, 'created');

            return $template;
        });

        return response()->json(['data' => $template], 201);
    }

    public function update(SaveSmsTemplateRequest $request, SmsTemplate $template, NotificationTemplateRenderer $renderer): JsonResponse
    {
        $data = $request->validated();
        $renderer->validateMarkers($data['body']);
        abort_if(mb_strlen(mb_convert_encoding($data['body'], 'UTF-16LE', 'UTF-8'), '8bit') / 2 > 335, 422, 'O SMS não pode exceder 335 unidades UTF-16.');
        DB::transaction(function () use ($data, $request, $template): void {
            $current = SmsTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página.');
            $current->update([...$data, 'row_version' => $current->row_version + 1, 'updated_by_user_id' => $request->user()->id]);
            $this->audit($request, $current, 'updated');
        });

        return response()->json(['data' => $template->fresh()]);
    }

    public function destroy(Request $request, SmsTemplate $template): JsonResponse
    {
        abort_unless($request->user()->canManageEmail(), 403);
        $data = $request->validate(['row_version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($data, $request, $template): void {
            $current = SmsTemplate::query()->lockForUpdate()->findOrFail($template->id);
            abort_if($current->row_version !== (int) $data['row_version'], 409, 'O modelo foi alterado. Atualize a página.');
            $current->delete();
            $this->audit($request, $current, 'deleted');
        });

        return response()->json(['deleted' => true]);
    }

    private function audit(Request $request, SmsTemplate $template, string $action): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'action' => 'sms_template.'.$action,
            'metadata' => json_encode(['template_id' => $template->id, 'version' => $template->row_version]), 'created_at' => now()]);
    }
}
