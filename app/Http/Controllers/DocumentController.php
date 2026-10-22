<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate(['owner' => ['required', 'string', 'max:120', 'regex:/^(folha:\d{4}-\d{2}-\d{2}|pedido:[a-zA-Z0-9-]+|mapa:[a-zA-Z0-9-]+)$/']]);

        return response()->json(['data' => DB::table('documents')->where('owner', $v['owner'])->orderByDesc('created_at')->get(['id', 'owner', 'name', 'mime_type as type', 'size', 'created_at as data'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate(['owner' => ['required', 'string', 'max:120', 'regex:/^(folha:\d{4}-\d{2}-\d{2}|pedido:[a-zA-Z0-9-]+|mapa:[a-zA-Z0-9-]+)$/'], 'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480']]);
        $id = (string) Str::uuid();
        $file = $v['file'];
        $path = $file->store('documents', 'local');
        abort_if($path === false, 500, 'Não foi possível guardar o documento.');
        try {
            DB::table('documents')->insert(['id' => $id, 'owner' => $v['owner'], 'name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'path' => $path, 'created_by_user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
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
}
