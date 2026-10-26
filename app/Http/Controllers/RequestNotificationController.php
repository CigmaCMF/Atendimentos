<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequestNotificationRequest;
use App\Services\RequestNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RequestNotificationController extends Controller
{
    public function __construct(private RequestNotificationService $notifications) {}

    public function preview(Request $request, string $key): JsonResponse
    {
        $input = $request->validate(['event' => ['required', Rule::in(['confirmed', 'rescheduled', 'cancelled', 'not_completed', 'information'])]]);

        return response()->json(['data' => $this->notifications->preview($this->notifications->appointment($key), $input['event'], $request->user())]);
    }

    public function index(string $key): JsonResponse
    {
        $appointment = $this->notifications->appointment($key);

        return response()->json($appointment->serviceRequest->notifications()->with(['type', 'creator', 'deliveryEvents'])->latest('id')->paginate(25));
    }

    public function store(StoreRequestNotificationRequest $request, string $key): JsonResponse
    {
        $notification = $this->notifications->create($this->notifications->appointment($key), $request->user(), $request->validated());

        return response()->json(['data' => $notification->fresh()->load(['type', 'creator'])], 201);
    }
}
