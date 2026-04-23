<?php

namespace App\Providers;

use App\Models\ServiceOrder;
use App\Policies\ServiceOrderPolicy;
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
        Gate::policy(ServiceOrder::class, ServiceOrderPolicy::class);
    }
}
