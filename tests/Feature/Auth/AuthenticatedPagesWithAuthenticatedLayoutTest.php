<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())->authenticatedLayout('guardian-tests::app.authenticated')]);
});

test('the page uses the authenticated layout', function () {
    $this->actingAs($this->createUser());

    $this->get('/account/activity')->assertOk()->assertSee('app authenticated layout');
});
