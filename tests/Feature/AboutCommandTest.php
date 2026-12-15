<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->default(),
        Fortress::make()->admin()->plugin(ActivityPlugin::make()),
    ]);
});

test('about lists the plugin and its page', function () {
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
    $about = json_decode(Artisan::output(), true)['guardian'];

    expect($about['fortress_admin_plugins'])->toBe('activity');
    expect($about['fortress_admin_features'])->toContain('account-events');
    expect($about['fortress_default_features'])->not->toContain('account-events');
    expect($about['pruning'])->toBe('scheduled daily');
});
