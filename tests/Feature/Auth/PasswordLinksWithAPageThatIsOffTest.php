<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Fixtures\Features\UpdatePasswordFeature;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->feature(UpdatePasswordFeature::class)->plugin(ActivityPlugin::make())]);
});

test('a page that is off is left out', function () {
    expect(ActivityPlugin::get()->getUpdatePasswordUrl())->toBeNull();
});
