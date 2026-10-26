<?php

namespace App\Http\Controllers;

use App\Services\NotificationStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SmsWebhookController extends Controller
{
    public function __invoke(Request $request, NotificationStatusService $statuses): JsonResponse
    {
        $secret = (string) config('services.sms.webhook_token');
        abort_if($secret === '', 503, 'O callback SMS não está configurado.');
        abort_unless(hash_equals($secret, (string) $request->bearerToken()), 401);
        $input = $request->validate([
            'data' => ['required', 'array', 'list', 'min:1', 'max:500'],
            'data.*.id' => ['required', 'integer', 'min:1'],
            'data.*.state_id' => ['required', 'integer', Rule::in(range(1, 8))],
            'data.*.schedule.app_id' => ['sometimes', 'integer', Rule::in([(int) config('services.sms.app_id')])],
        ]);
        foreach ($input['data'] as $message) {
            $statuses->receive((int) $message['id'], (int) $message['state_id']);
        }

        return response()->json(['received' => true]);
    }
}
