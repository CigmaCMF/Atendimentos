<?php

namespace App\Http\Controllers;

use App\Services\McpArtisanOperations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class McpArtisanController extends Controller
{
    public function __invoke(Request $request, McpArtisanOperations $operations): JsonResponse
    {
        $validated = $request->validate([
            'operation' => ['required', Rule::in(McpArtisanOperations::OPERATIONS)],
            'parameters' => ['required_if:operation,run', 'array:path,method,command,arguments'],
            'parameters.command' => ['required_if:operation,run', 'string', 'max:255', 'not_regex:/\x00/'],
            'parameters.arguments' => ['sometimes', 'array', 'list', 'max:100'],
            'parameters.arguments.*' => ['string', 'max:16384', 'not_regex:/\x00/'],
            'parameters.path' => ['sometimes', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_\/{\}-]*$/D'],
            'parameters.method' => ['sometimes', Rule::in(['GET', 'POST', 'PATCH', 'PUT', 'DELETE', 'OPTIONS', 'HEAD'])],
        ]);
        $allowed = match ($validated['operation']) {
            'run' => ['command', 'arguments'], 'routes' => ['path', 'method'], default => [],
        };
        abort_if(array_diff(array_keys($validated['parameters'] ?? []), $allowed) !== [], 422, 'Unexpected parameters for this operation.');
        abort_if(array_diff(array_keys($request->all()), ['operation', 'parameters']) !== [], 422, 'Use a registered Artisan command and an argument array.');

        return response()->json($operations->run($validated['operation'], $validated['parameters'] ?? [], $request))->header('Cache-Control', 'no-store');
    }
}
