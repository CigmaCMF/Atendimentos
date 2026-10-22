<?php

namespace App\Http\Controllers;

use App\Exceptions\EntitiesApiException;
use App\Services\EntitiesApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntityLookupController extends Controller
{
    public function __invoke(Request $request, EntitiesApiClient $entities): JsonResponse
    {
        $validated = $request->validate(['nif' => ['required', 'string', 'digits:9']]);

        try {
            return response()->json($entities->search($validated['nif']));
        } catch (EntitiesApiException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->getCode());
        }
    }
}
