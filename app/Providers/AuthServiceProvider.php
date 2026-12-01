<?php

namespace App\Providers;

use App\Models\Aprendiz;
use App\Models\User;
use App\Policies\AprendizPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Aprendiz::class, AprendizPolicy::class);

        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
    }
}
