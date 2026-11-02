<?php

namespace App\Models;

use App\Services\Notifications\NotificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_request_id', 'appointment_id', 'notification_type_id', 'created_by_user_id', 'idempotency_key', 'intent_hash', 'appointment_version', 'request_version', 'event_type', 'identification_number', 'recipient', 'body', 'status', 'sms_message_id', 'sms_state_id', 'submission_started_at', 'submitted_at', 'completed_at', 'last_error', 'subject', 'email_template_id', 'email_template_version', 'mail_message_id', 'mail_recipient', 'sms_template_id', 'sms_template_version', 'email_signature'])]
class RequestNotification extends Model
{
    use HasFactory;

    protected $hidden = ['intent_hash', 'idempotency_key', 'email_signature'];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return ['email_signature' => 'array', 'status' => NotificationStatus::class, 'sms_message_id' => 'integer', 'sms_state_id' => 'integer', 'submission_started_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime'];
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(NotificationType::class, 'notification_type_id')->withTrashed();
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id')->select(['id', 'name', 'username']);
    }

    public function deliveryEvents(): HasMany
    {
        return $this->hasMany(NotificationDeliveryEvent::class)->orderBy('id');
    }
}
