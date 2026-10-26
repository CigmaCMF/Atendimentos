<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['public_id', 'holiday_date', 'description', 'row_version', 'imported_version'])]
class Holiday extends Model
{
    protected function casts(): array
    {
        return [
            'holiday_date' => DateOnly::class,
            'row_version' => 'integer',
            'imported_version' => 'integer',
        ];
    }
}
