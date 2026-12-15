<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Datalogix\GuardianActivity\ActivityPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DashboardPlugin::make())->plugin(ActivityPlugin::make())]);
});

test('the activity is listed after the pages before it', function () {
    $links = Guardian::getAuthenticatedPages();

    expect(array_column($links, 'page'))->toBe(['dashboard', 'account-events']);
    expect($links[1]['url'])->toBe(url('/account/activity'));
    expect($links[1]['isDangerous'])->toBeFalse();
});

test('the label is translated', function () {
    app()->setLocale('pt_BR');

    expect(Guardian::getAuthenticatedPages()[1]['label'])->toBe('Atividade da conta');
});

test('the activity can leave the menu', function () {
    $fortress = Guardian::getDefaultFortress()->withoutAuthenticatedPage('account-events');

    expect(array_column($fortress->getAuthenticatedPages(), 'page'))->toBe(['dashboard']);
    expect($fortress->usesAuthenticatedLayout('account-events'))->toBeTrue();
});
