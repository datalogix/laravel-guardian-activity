<?php

namespace Datalogix\GuardianActivity;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ActivityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/guardian-activity.php', 'guardian-activity');

        $this->app->scoped(ActivityLog::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/guardian-activity.php' => config_path('guardian-activity.php'),
        ], 'guardian-activity-config');

        // The tags of Guardian: publishing its migrations, views or pages publishes those of the plugin too.
        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'guardian-migrations');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'guardian');
        $this->publishes([
            __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/guardian'),
        ], 'guardian-views');

        $pages = $this->app->resourcePath('js/pages/'.InertiaAdapter::DEFAULT_PREFIX);
        $this->publishes([__DIR__.'/../resources/js/vue' => $pages], 'guardian-inertia-vue');
        $this->publishes([__DIR__.'/../resources/js/react' => $pages], 'guardian-inertia-react');

        // Like Guardian's: its own folder, as the files of both would have the same names.
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
        $this->loadJsonTranslationsFrom($this->app->langPath('vendor/guardian-activity'));
        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/guardian-activity'),
        ], 'guardian-activity-lang');
        Guardian::registerPageLines(__DIR__.'/../resources/lines.json');

        // Rolling back finds it even once no fortress uses the plugin; the fortresses that do load it otherwise.
        if ((config('guardian.migrations') ?? true) && $this->app->runningConsoleCommand('migrate:rollback', 'migrate:reset', 'migrate:status')) {
            $this->loadMigrationsFrom([__DIR__.'/../database/migrations/2026_01_01_000006_create_account_events_table.php']);
        }

        Event::listen(AccountEventRecorded::class, fn (AccountEventRecorded $event) => app(ActivityLog::class)->store($event));

        // Kept while any fortress may have kept some: the table outlives the plugin.
        Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event) => $event->secretsOnly || app(ActivityLog::class)->forget($event->user));
        Event::listen(CollectingUserData::class, fn (CollectingUserData $event) => $event->add('activity', array_map(
            fn (array $event) => array_diff_key($event, array_flip(['id', 'time'])),
            app(ActivityLog::class)->list($event->user, null),
        )));
    }
}
