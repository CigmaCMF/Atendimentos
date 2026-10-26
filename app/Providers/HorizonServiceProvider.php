<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        Horizon::auth(fn (Request $request): bool => $request->user()?->canManageEmail() ?? false);
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn ($user): bool => $user->canManageEmail());
    }
}
