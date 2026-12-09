<?php

namespace App\Providers;

use App\Auth\UserProvider;
use App\Company;
use App\Policies\InvoicePolicy;
use App\Policies\TransactionPolicy;
use App\Receipts\Invoice;
use App\Transaction;
use App\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Invoice::class => InvoicePolicy::class,
        Transaction::class => TransactionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::define('access-company', function (User $user, Company|string $company): bool {
            $companyId = $company instanceof Company ? $company->getKey() : $company;

            return $user->companies()->whereKey($companyId)->exists();
        });

        Auth::provider('custom', function ($app, array $config) {
            return new UserProvider($app['hash'], $config['model']);
        });
    }
}
