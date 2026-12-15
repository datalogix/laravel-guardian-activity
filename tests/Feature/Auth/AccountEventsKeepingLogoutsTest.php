<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::LoggedOut]))]);
});

beforeEach(function () {
    Notification::fake();
});

test('logouts are kept when asked for', function () {
    $this->actingAs($this->createUser());

    app(Logout::class)();

    expect($this->types())->toBe(['logged_out']);
});
