<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Prunables\AccountEventsPrunable;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Enums\DeviceAccountEvent;
use Datalogix\GuardianPluginKit\Support\KnownDevices;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Illuminate\Support\Facades\DB;

class ActivityPluginTest extends TestCase
{
    protected const MIGRATION = 'create_account_events_table';

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->plugin(ActivityPlugin::make())];
    }

    protected function keepingOnlyFailedSignIns(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::LoginFailed]))];
    }

    protected function keepingNewDevicesOnly(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [DeviceAccountEvent::NewDevice]))];
    }

    protected function withoutThePage(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->plugin(ActivityPlugin::make(routeAction: false))];
    }

    protected function withoutThePlugin(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function fortress(): Fortress
    {
        return Guardian::getCurrentOrDefaultFortress();
    }

    protected function record(AccountEvent $event): void
    {
        $this->fortress()->recordAccountEvent($this->createUser(), $event);
    }

    protected function types(): array
    {
        return DB::table('account_events')->orderBy('id')->pluck('type')->all();
    }

    protected function migrationPaths(): string
    {
        return implode('|', $this->app->make('migrator')->paths());
    }

    public function test_it_is_found_by_its_class(): void
    {
        $this->assertTrue($this->fortress()->hasPlugin(ActivityPlugin::class));
        $this->assertSame($this->fortress(), ActivityPlugin::for($this->fortress())->getFortress());
        $this->assertSame(ActivityPlugin::get(), ActivityPlugin::for($this->fortress()));
    }

    public function test_the_recommended_events_are_kept_by_default(): void
    {
        $plugin = ActivityPlugin::get();

        $this->assertTrue($plugin->keeps(AccountEvent::LoginSucceeded));
        $this->assertTrue($plugin->keeps(AccountEvent::PasswordChanged));
        $this->assertFalse($plugin->keeps(AccountEvent::Logout));
        $this->assertFalse($plugin->keeps(DeviceAccountEvent::NewDevice));
    }

    public function test_the_config_leaves_out_events_for_fortresses_that_do_not_choose(): void
    {
        config(['guardian-activity.except' => ['login_failed']]);

        $this->assertFalse(ActivityPlugin::get()->keeps(AccountEvent::LoginFailed));
        $this->assertTrue(ActivityPlugin::get()->keeps(AccountEvent::LoginSucceeded));
    }

    #[WithFortresses('keepingOnlyFailedSignIns')]
    public function test_each_option_takes_the_place_of_its_config(): void
    {
        config(['guardian-activity.only' => ['login_succeeded'], 'guardian-activity.except' => ['login_failed']]);
        $plugin = ActivityPlugin::get();

        $this->assertFalse($plugin->keeps(AccountEvent::LoginSucceeded));
        $this->assertFalse($plugin->keeps(AccountEvent::LoginFailed));

        $plugin->configure(except: []);

        $this->assertTrue($plugin->keeps(AccountEvent::LoginFailed));
    }

    #[WithFortresses('keepingOnlyFailedSignIns')]
    public function test_the_events_not_asked_for_are_not_stored(): void
    {
        $this->record(AccountEvent::LoginSucceeded);
        $this->record(AccountEvent::LoginFailed);

        $this->assertSame(['login_failed'], $this->types());
    }

    #[WithFortresses('keepingOnlyFailedSignIns')]
    public function test_configuring_again_keeps_what_is_not_passed(): void
    {
        $plugin = ActivityPlugin::get()->configure(except: [AccountEvent::LoginSucceeded]);

        $this->assertTrue($plugin->keeps(AccountEvent::LoginFailed));
        $this->assertFalse($plugin->keeps(AccountEvent::PasswordChanged));

        $plugin->configure(routeSlug: 'my/activity');

        $this->assertSame('/my/activity', $plugin->getAccountEventsFeature()->getRouteSlug());
        $this->assertTrue($plugin->keeps(AccountEvent::LoginFailed));
        $this->assertFalse($plugin->keeps(AccountEvent::PasswordChanged));

        $plugin->configure(only: [AccountEvent::PasswordChanged]);

        $this->assertTrue($plugin->getAccountEventsFeature()->hasFeature());
        $this->assertSame('/my/activity', $plugin->getAccountEventsFeature()->getRouteSlug());
        $this->assertTrue($plugin->keeps(AccountEvent::PasswordChanged));
        $this->assertFalse($plugin->keeps(AccountEvent::LoginFailed));
    }

    #[WithFortresses('withoutThePlugin')]
    public function test_a_fortress_without_the_plugin_keeps_nothing(): void
    {
        $this->record(AccountEvent::LoginSucceeded);

        $this->assertFalse($this->fortress()->hasPlugin(ActivityPlugin::class));
        $this->assertFalse(ActivityPlugin::keepsFor($this->fortress(), AccountEvent::LoginSucceeded));
        $this->assertSame([], $this->types());
    }

    #[WithFortresses('withoutThePage')]
    public function test_the_activity_is_kept_without_the_page(): void
    {
        $this->record(AccountEvent::LoginSucceeded);

        $this->assertSame(['login_succeeded'], $this->types());
        $this->assertNull(ActivityPlugin::get()->accountEventsUrl());
        $this->assertSame(['update-password'], array_column($this->fortress()->getSignedInPages(), 'page'));
        $this->actingAs($this->createUser())->get('/account/activity')->assertNotFound();
    }

    public function test_the_page_is_listed_for_signed_in_users_as_account_activity(): void
    {
        $pages = collect($this->fortress()->getSignedInPages())->keyBy('page');

        $this->assertSame(
            ['page' => 'account-events', 'label' => 'Account activity', 'url' => url('/account/activity'), 'danger' => false],
            $pages['account-events'],
        );
    }

    public function test_the_page_is_listed_at_order_60(): void
    {
        $fortress = $this->fortress();

        $fortress->signedInPage('update-password', 'Update password', order: 59);
        $this->assertSame(['update-password', 'account-events'], array_column($fortress->getSignedInPages(), 'page'));

        $fortress->signedInPage('update-password', 'Update password', order: 61);
        $this->assertSame(['account-events', 'update-password'], array_column($fortress->getSignedInPages(), 'page'));
    }

    public function test_devices_are_tracked_while_sign_ins_are_kept(): void
    {
        $this->assertTrue(KnownDevices::tracks($this->fortress()));
    }

    #[WithFortresses('keepingNewDevicesOnly')]
    public function test_devices_are_tracked_while_new_devices_are_kept(): void
    {
        $this->assertTrue(KnownDevices::tracks($this->fortress()));
    }

    #[WithFortresses('keepingOnlyFailedSignIns')]
    public function test_devices_are_not_tracked_for_the_activity_without_sign_ins(): void
    {
        $this->assertFalse(KnownDevices::tracks($this->fortress()));
    }

    public function test_the_activity_is_pruned_after_the_configured_days(): void
    {
        config(['guardian-activity.prune_days' => 10]);

        $this->record(AccountEvent::LoginFailed);
        $this->travel(5)->days();
        $this->record(AccountEvent::LoginSucceeded);
        $this->travel(6)->days();

        $this->assertInstanceOf(AccountEventsPrunable::class, $this->fortress()->getPrunables()['account-events']);
        $this->artisan('guardian:prune')->assertSuccessful();

        $this->assertSame(['login_succeeded'], $this->types());
    }

    public function test_the_migration_is_loaded_while_a_fortress_has_the_plugin(): void
    {
        $this->assertContains(true, $this->fortress()->getMigrations());
        $this->assertStringContainsString(static::MIGRATION, $this->migrationPaths());
    }

    #[WithFortresses('withoutThePlugin')]
    public function test_the_migration_is_not_loaded_without_the_plugin(): void
    {
        $this->assertStringNotContainsString(static::MIGRATION, $this->migrationPaths());
    }
}
