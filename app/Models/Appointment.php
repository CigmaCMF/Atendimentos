<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['public_id', 'service_request_id', 'service_date', 'starts_at', 'ends_at', 'type', 'status', 'cancellation_type', 'resolution_reason', 'closure_code', 'work_order_number', 'registered_at', 'hold_expires_at', 'session_key', 'booking_group_id', 'is_bank', 'exception_reason', 'created_by_user_id', 'row_version', 'imported_version', 'imported_from_access'])]
class Appointment extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'service_date' => DateOnly::class,
            'registered_at' => 'immutable_datetime',
            'hold_expires_at' => 'immutable_datetime',
            'is_bank' => 'boolean',
            'imported_from_access' => 'boolean',
            'row_version' => 'integer',
            'imported_version' => 'integer',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function bookingGroup(): BelongsTo
    {
        return $this->belongsTo(BookingGroup::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AppointmentEvent::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public static function typeForCode(string $code): string
    {
        if ($code === 'A agendar') {
            return 'hold';
        }
        if ($code === 'Reserva') {
            return 'reservation';
        }
        if (mb_strtoupper($code) === 'TOLERÂNCIA' || str_starts_with($code, 'FNC-TOLERÂNCIA-')) {
            return 'tolerance';
        }
        if (str_starts_with($code, 'FNC-FERIADO-') || str_starts_with($code, 'FNC-_-')) {
            return 'blocked';
        }

        return 'collection';
    }

    public static function outcomeFor(string $status, ?string $cancellationType): string
    {
        return match ($status) {
            'completed' => 'Sim', 'not_completed' => 'Não',
            'cancelled' => match ($cancellationType) {
                'citizen' => 'Cancelado pelo Munícipe', 'department' => 'Cancelado pelo Departamento', default => 'Outro',
            },
            default => '',
        };
    }
}
