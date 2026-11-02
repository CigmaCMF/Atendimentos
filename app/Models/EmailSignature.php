<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmailSignature extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'body', 'image_path', 'image_width', 'row_version', 'updated_by_user_id'];

    protected $hidden = ['image_path'];

    protected function casts(): array
    {
        return ['image_width' => 'integer', 'row_version' => 'integer'];
    }
}
