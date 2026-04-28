<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\SlotUpdated;
use App\Listeners\BumpSlotVersion;
use App\Services\WaitlistService;
use App\Support\SlotChangeNotifier;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Singletons keep state consistent within a request and make tests cheap to wire.
        $this->app->singleton(SlotChangeNotifier::class, function ($app) {
            return new SlotChangeNotifier($app->make(CacheRepository::class));
        });

        $this->app->singleton(WaitlistService::class, function ($app) {
            return new WaitlistService(
                offerWindowMinutes: (int) config('waitlist.offer_window_minutes', 5),
            );
        });
    }

    public function boot(): void
    {
        Event::listen(SlotUpdated::class, BumpSlotVersion::class);
    }
}
