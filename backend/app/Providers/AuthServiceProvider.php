<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Define gates for permissions
        Gate::define('manage-customers', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('customer:create');
        });

        Gate::define('manage-products', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('product:create');
        });

        Gate::define('manage-orders', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('order:create');
        });

        Gate::define('manage-rules', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('rule:create');
        });

        Gate::define('manage-quotations', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('quotation:create');
        });

        Gate::define('manage-users', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('view-reports', function (User $user) {
            return $user->isAdmin() || $user->hasPermission('report:read');
        });
    }
}
