<?php

namespace App\Providers;

use App\Models\AccessRight;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (['customers', 'users'] as $module) {
            foreach (AccessRight::ACTIONS as $action) {
                Gate::define($module.'.'.$action, fn (User $user) => filled(config('freedom.company')) && AccessRight::forUser($user, $module)
                    ->where('can_'.$action, true)->exists()
                );
            }
        }
    }
}
