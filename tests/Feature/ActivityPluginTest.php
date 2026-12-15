<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Datalogix\GuardianDevices\Enums\DeviceAccountEvent;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DashboardPlugin::make())->plugin(ActivityPlugin::make())]);
});

it('is found by its class', function () {
    expect($this->fortress()->hasPlugin(ActivityPlugin::class))->toBeTrue();
    expect(ActivityPlugin::for($this->fortress())->getFortress())->toBe($this->fortress());
    expect(ActivityPlugin::for($this->fortress()))->toBe(ActivityPlugin::get());
});

test('the recommended events are kept by default', function () {
    $plugin = ActivityPlugin::get();

    expect($plugin->keeps(AccountEvent::LoggedIn))->toBeTrue();
    expect($plugin->keeps(AccountEvent::PasswordChanged))->toBeTrue();
    expect($plugin->keeps(AccountEvent::LoggedOut))->toBeFalse();
    expect($plugin->keeps(DeviceAccountEvent::LoggedInFromNewDevice))->toBeFalse();
});

test('the config leaves out events for fortresses that do not choose', function () {
    config(['guardian-activity.except' => ['login_failed']]);

    expect(ActivityPlugin::get()->keeps(AccountEvent::LoginFailed))->toBeFalse();
    expect(ActivityPlugin::get()->keeps(AccountEvent::LoggedIn))->toBeTrue();
});

test('the page is listed for logged in users as account activity', function () {
    $pages = collect($this->fortress()->getAuthenticatedPages())->keyBy('page');

    expect($pages['account-events'])->toBe(
        ['page' => 'account-events', 'label' => 'Account activity', 'url' => url('/account/activity'), 'isDangerous' => false],
    );
});

test('the page is listed at order 60', function () {
    $fortress = $this->fortress();

    $fortress->authenticatedPage('dashboard', 'Dashboard', order: 59);
    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['dashboard', 'account-events']);

    $fortress->authenticatedPage('dashboard', 'Dashboard', order: 61);
    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['account-events', 'dashboard']);
});

test('the migration is loaded while a fortress has the plugin', function () {
    expect($this->fortress()->getMigrations())->toContain(true);
    expect($this->migrationPaths())->toContain('create_account_events_table');
});

test('the page has no response and no rate limit by default', function () {
    $feature = ActivityPlugin::get()->getAccountEventsFeature();

    expect($feature->getResponse())->toBe('');
    expect($feature->getMaxAttempts())->toBeFalse();
});
