<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

test('the console keeps no ip address or device', function () {
    Notification::fake();
    RequestOrigin::markAsConsole($this->app['request']);
    $user = $this->createUser();

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    $event = app(ActivityLog::class)->list($user)[0];
    expect($event['ip_address'])->toBeNull();
    expect($event['device'])->toBeNull();
});
