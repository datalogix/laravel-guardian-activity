<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Fixtures\Features\UpdatePasswordFeature;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(function (): array {
        $fortress = Fortress::make()->basic()->feature(UpdatePasswordFeature::class)->plugin(ActivityPlugin::make());
        $fortress->getFeature(UpdatePasswordFeature::class)->configure();

        return [$fortress];
    });
});

test('the page to change the password comes first', function () {
    expect(ActivityPlugin::get()->getUpdatePasswordUrl())->toBe(url('/settings/password'));

    $this->actingAs($this->createUser())->get('/account/activity')->assertSee('change: '.url('/settings/password'), false);
})->group('livewire');

// The forgot-password page sends a logged-in user away, so it is no way to change the password here.
test('without a page to change the password there is no link', function () {
    expect(Fortress::make()->basic('other')->plugin(ActivityPlugin::make())->getPlugin(ActivityPlugin::class)->getUpdatePasswordUrl())->toBeNull();
});
