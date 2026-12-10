<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use Orion\Http\Controllers\Controller;

class RequestSearchController extends Controller
{
    protected $model = ServiceRequest::class;

    public function resolveUser(): ?Authenticatable
    {
        return request()->user();
    }

    public function filterableBy(): array
    {
        return ['id', 'request_number', 'request_code', 'nif', 'parish', 'submission_channel', 'submitted_at', 'appointments.service_date', 'appointments.status', 'latestNotification.status', 'latestNotification.notification_type_id', 'notifications.status', 'notifications.notification_type_id'];
    }

    public function searchableBy(): array
    {
        return ['request_number', 'request_code', 'applicant_name', 'nif', 'phone'];
    }

    public function sortableBy(): array
    {
        return ['id', 'request_number', 'request_code', 'applicant_name', 'submitted_at', 'created_at'];
    }

    public function includes(): array
    {
        return ['appointments', 'latestNotification.type', 'latestNotification.creator'];
    }

    public function alwaysIncludes(): array
    {
        return ['appointments', 'latestNotification.type', 'latestNotification.creator'];
    }

    public function exposedScopes(): array
    {
        return ['withoutNotifications'];
    }

    public function limit(): int
    {
        return 15;
    }

    public function maxLimit(): ?int
    {
        return 100;
    }
}
