<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['public_id', 'printed_date', 'printed_at', 'file_name', 'location', 'document_id', 'user_id', 'row_version', 'imported_version'])]
class PrintLog extends Model
{
    protected function casts(): array
    {
        return [
            'printed_date' => DateOnly::class,
            'printed_at' => 'immutable_datetime',
            'row_version' => 'integer',
            'imported_version' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
