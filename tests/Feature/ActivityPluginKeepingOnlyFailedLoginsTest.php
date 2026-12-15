<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::LoginFailed]))]);
});

test('each option takes the place of its config', function () {
    config(['guardian-activity.only' => ['logged_in'], 'guardian-activity.except' => ['login_failed']]);
    $plugin = ActivityPlugin::get();

    expect($plugin->keeps(AccountEvent::LoggedIn))->toBeFalse();
    expect($plugin->keeps(AccountEvent::LoginFailed))->toBeFalse();

    $plugin->configure(except: []);

    expect($plugin->keeps(AccountEvent::LoginFailed))->toBeTrue();
});

test('the events not asked for are not stored', function () {
    $this->record(AccountEvent::LoggedIn);
    $this->record(AccountEvent::LoginFailed);

    expect($this->types())->toBe(['login_failed']);
});

test('configuring again keeps what is not passed', function () {
    $plugin = ActivityPlugin::get()->configure(except: [AccountEvent::LoggedIn]);

    expect($plugin->keeps(AccountEvent::LoginFailed))->toBeTrue();
    expect($plugin->keeps(AccountEvent::PasswordChanged))->toBeFalse();

    $plugin->configure(accountEventsRouteSlug: 'my/activity');

    expect($plugin->getAccountEventsFeature()->getRouteSlug())->toBe('/my/activity');
    expect($plugin->keeps(AccountEvent::LoginFailed))->toBeTrue();
    expect($plugin->keeps(AccountEvent::PasswordChanged))->toBeFalse();

    $plugin->configure(only: [AccountEvent::PasswordChanged]);

    expect($plugin->getAccountEventsFeature()->isEnabled())->toBeTrue();
    expect($plugin->getAccountEventsFeature()->getRouteSlug())->toBe('/my/activity');
    expect($plugin->keeps(AccountEvent::PasswordChanged))->toBeTrue();
    expect($plugin->keeps(AccountEvent::LoginFailed))->toBeFalse();
});
