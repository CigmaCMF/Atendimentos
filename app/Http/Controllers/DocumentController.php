<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate(['owner' => ['required', 'string', 'max:120', 'regex:/^(folha:\d{4}-\d{2}-\d{2}|pedido:[a-zA-Z0-9-]+|mapa:[a-zA-Z0-9-]+)$/']]);

        return response()->json(['data' => DB::table('documents')->where($this->ownership($v['owner']))->orderByDesc('created_at')->get(['id', 'name', 'mime_type as type', 'size', 'created_at as data'])->map(fn (object $row): array => (array) $row + ['owner' => $v['owner']])]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate(['owner' => ['required', 'string', 'max:120', 'regex:/^(folha:\d{4}-\d{2}-\d{2}|pedido:[a-zA-Z0-9-]+|mapa:[a-zA-Z0-9-]+)$/'], 'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480']]);
        $ownership = $this->ownership($v['owner'], ensureDay: true);
        $id = (string) Str::uuid();
        $file = $v['file'];
        $path = $file->store('documents', 'local');
        abort_if($path === false, 500, 'Não foi possível guardar o documento.');
        try {
            Document::query()->create($ownership + ['id' => $id, 'name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'path' => $path, 'created_by_user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return response()->json(['id' => $id], 201);
    }

    public function show(string $id): StreamedResponse
    {
        $document = DB::table('documents')->where('id', $id)->first();
        abort_unless($document, 404);

        return Storage::disk('local')->download($document->path, $document->name, ['Content-Type' => $document->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $document = DB::table('documents')->where('id', $id)->first();
        abort_unless($document, 404);
        abort_unless($document->created_by_user_id === $request->user()->id || $request->user()->isAdministrator(), 403);
        Storage::disk('local')->delete($document->path);
        DB::table('documents')->where('id', $id)->delete();

        return response()->json(['deleted' => true]);
    }

    private function ownership(string $owner, bool $ensureDay = false): array
    {
        [$type, $key] = explode(':', $owner, 2);
        if ($type === 'folha') {
            Validator::make(['date' => $key], ['date' => ['required', 'date_format:Y-m-d']])->validate();
            if ($ensureDay) {
                DB::table('service_days')->insertOrIgnore(['date' => $key]);
            }

            return ['kind' => 'service_sheet', 'service_date' => $key];
        }
        $appointmentId = DB::table('appointments')->where('public_id', $key)->value('id');
        abort_unless($appointmentId, 404, 'Marcação não encontrada.');

        return ['kind' => $type === 'mapa' ? 'map' : 'attachment', 'appointment_id' => $appointmentId];
    }
}
