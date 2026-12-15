<?php

namespace Datalogix\GuardianActivity;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ActivityServiceProvider extends ServiceProvider
{
    use RegistersPluginFiles;

    public function register(): void
    {
        $this->registerPluginFiles('guardian-activity', dirname(__DIR__));

        $this->app->scoped(ActivityLog::class);
    }

    public function boot(): void
    {
        Event::listen(AccountEventRecorded::class, fn (AccountEventRecorded $event) => app(ActivityLog::class)->store($event));

        // Kept while any fortress may have kept some: the table outlives the plugin.
        Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event): bool => $event->secretsOnly || app(ActivityLog::class)->forget($event->user));
        Event::listen(CollectingUserData::class, fn (CollectingUserData $event) => $event->addSection('activity', array_map(
            fn (array $event): array => array_diff_key($event, array_flip(['id', 'time'])),
            app(ActivityLog::class)->list($event->user, null),
        )));
    }
}
