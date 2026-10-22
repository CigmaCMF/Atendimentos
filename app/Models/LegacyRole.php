<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LegacyRole extends Model
{
    protected $table = 'legacy_roles';

    public $incrementing = false;

    protected $fillable = ['id', 'name', 'display_name'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'legacy_user_roles');
    }
}
