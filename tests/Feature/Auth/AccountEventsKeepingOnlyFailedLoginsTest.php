<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Datalogix\GuardianActivity\Tests\Concerns\LogsInWithAPassword;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class, LogsInWithAPassword::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::LoginFailed]))]);
});

beforeEach(function () {
    Notification::fake();
});

test('a fortress keeps only what it asks for', function () {
    $this->login('wrong-password');
    $this->login();

    expect($this->types())->toBe(['login_failed']);
});
