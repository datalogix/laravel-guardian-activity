<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DashboardPlugin::make())->plugin(ActivityPlugin::make(accountEvents: false))]);
});

test('the activity is kept without the page', function () {
    $this->record(AccountEvent::LoggedIn);

    expect($this->types())->toBe(['logged_in']);
    expect(ActivityPlugin::get()->getAccountEventsUrl())->toBeNull();
    expect(array_column($this->fortress()->getAuthenticatedPages(), 'page'))->toBe(['dashboard']);
    $this->actingAs($this->createUser())->get('/account/activity')->assertNotFound();
});
