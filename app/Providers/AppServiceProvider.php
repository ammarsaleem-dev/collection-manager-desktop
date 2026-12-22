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
use Illuminate\Support\Facades\File;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $databasePath = config('database.connections.sqlite.database');
        if (is_string($databasePath) && $databasePath !== ':memory:') {
            File::ensureDirectoryExists(dirname($databasePath));
        }

        foreach ([Customer::class, CollectionCase::class, CollectionFollowup::class, CollectionPromise::class, Receipt::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
