<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Exceptions\ActivityConfigurationException;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianDevices\DevicesPlugin;
use Datalogix\GuardianDevices\Enums\DeviceAccountEvent;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DevicesPlugin::make())->plugin(ActivityPlugin::make())]);
});

test('keeping the new devices needs the devices plugin', function () {
    $fortress = Fortress::make()->id('app')->plugin($plugin = ActivityPlugin::make(only: ['logged_in_from_new_device']));

    expect(fn () => $plugin->validate($fortress))->toThrow(ActivityConfigurationException::class, ActivityConfigurationException::newDevicesWithoutTracking('app')->getMessage());
});

test('keeping the new devices with the devices plugin is valid', function () {
    $fortress = Fortress::make()->id('app')->plugin(DevicesPlugin::make())->plugin($plugin = ActivityPlugin::make(only: ['logged_in_from_new_device']));

    $plugin->validate($fortress);

    expect($plugin->keeps(DeviceAccountEvent::LoggedInFromNewDevice))->toBeTrue();
});

test('keeping the logins does not need it', function () {
    $fortress = Fortress::make()->id('app')->plugin($plugin = ActivityPlugin::make());

    $plugin->validate($fortress);

    expect(DevicesPlugin::enabledFor($fortress))->toBeFalse();
});

test('a login from a new device is listed so', function () {
    $user = $this->createUser();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'password'));

    expect(app(ActivityLog::class)->list($user)[0]['description'])->toEndWith('new device');
});
