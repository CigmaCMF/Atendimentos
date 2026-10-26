<?php

namespace App\Http\Controllers;

use App\Exceptions\SmsApiException;
use App\Services\SmsSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsSubscriptionController extends Controller
{
    public function show(Request $request, SmsSubscriptionService $subscriptions): JsonResponse
    {
        return $this->respond($request, fn (): array => $subscriptions->status());
    }

    public function update(Request $request, SmsSubscriptionService $subscriptions): JsonResponse
    {
        return $this->respond($request, fn (): array => $subscriptions->activate());
    }

    private function respond(Request $request, callable $action): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);
        try {
            return response()->json(['data' => $action()]);
        } catch (SmsApiException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }
    }
}
