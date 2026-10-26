<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SmsTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = ['event_type', 'name', 'body', 'row_version', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['row_version' => 'integer'];
    }
}
