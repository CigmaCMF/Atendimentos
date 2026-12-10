<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['request_number', 'request_code', 'reception_channel', 'applicant_name', 'nif', 'phone', 'email', 'address', 'parish', 'requested_items', 'notes', 'conditions_informed_at', 'conditions_informed_by_user_id', 'submitted_at', 'submission_channel', 'created_by_user_id', 'row_version', 'imported_version'])]
class ServiceRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'submitted_at' => 'immutable_datetime',
            'conditions_informed_at' => 'immutable_datetime',
            'row_version' => 'integer',
            'imported_version' => 'integer',
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(RequestNotification::class);
    }

    public function latestNotification(): HasOne
    {
        return $this->hasOne(RequestNotification::class)->latestOfMany();
    }

    public function scopeWithoutNotifications(Builder $query): void
    {
        $query->whereDoesntHave('notifications');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
