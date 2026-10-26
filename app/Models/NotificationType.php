<?php

namespace App\Models;

use App\Services\Notifications\NotificationChannel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'deleted_at'])]
class NotificationType extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['code' => NotificationChannel::class];
    }
}
