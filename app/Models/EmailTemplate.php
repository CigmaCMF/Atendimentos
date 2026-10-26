<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmailTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = ['event_type', 'name', 'subject', 'body', 'updated_by_user_id', 'row_version'];

    protected function casts(): array
    {
        return ['row_version' => 'integer'];
    }
}
