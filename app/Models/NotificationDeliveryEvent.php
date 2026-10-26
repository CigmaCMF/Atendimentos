<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['request_notification_id', 'sms_message_id', 'sms_state_id', 'event_key', 'received_at'])]
class NotificationDeliveryEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $hidden = ['event_key'];

    protected function casts(): array
    {
        return ['sms_message_id' => 'integer', 'sms_state_id' => 'integer', 'received_at' => 'immutable_datetime'];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(RequestNotification::class, 'request_notification_id');
    }
}
