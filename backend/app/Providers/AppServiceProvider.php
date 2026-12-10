<?php

namespace App\Providers;

use App\Models\Claim;
use App\Models\Listing;
use App\Observers\ClaimObserver;
use App\Observers\ListingObserver;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });

        // A13 (Dev A): notifications on new listings, new claims and completed pickups.
        Listing::observe(ListingObserver::class);
        Claim::observe(ClaimObserver::class);
    }
}
