<?php

namespace App\Providers;

use App\Models\CollectionCase;
use App\Models\CollectionFollowup;
use App\Models\CollectionPromise;
use App\Models\Customer;
use App\Models\Receipt;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ([Customer::class, CollectionCase::class, CollectionFollowup::class, CollectionPromise::class, Receipt::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
