<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.simple');

        // Адміністратор може все, окрім змін користувачів:
        // їх контролює UserPolicy (щоб не можна було видалити себе)
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            $target = $arguments[0] ?? null;

            if ($target instanceof User && in_array($ability, ['update', 'delete'], true)) {
                return null;
            }

            return $user->hasRole('admin') ? true : null;
        });

        // Правило, не пов'язане з жодною моделлю
        Gate::define('viewStats', fn (User $user) => $user->hasRole('admin'));
    }
}
