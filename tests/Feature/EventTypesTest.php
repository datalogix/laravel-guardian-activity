<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Support\Facades\Notification;
use ValueError;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

test('an event of a plugin is kept and listed', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro']);

    expect(app(ActivityLog::class)->list($user)[0]['description'])->toBe('Plan changed to pro');
});

test('the recommended events of a plugin are kept by default', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $fortress = Guardian::getDefaultFortress();

    expect(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PlanChanged))->toBeTrue();
    expect(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PaymentFailed))->toBeFalse();
});

test('events of a plugin are chosen by value', function () {
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $fortress = Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['payment_failed']));

    expect(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PaymentFailed))->toBeTrue();
    expect(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PlanChanged))->toBeFalse();
});

test('an unknown value fails', function () {
    expect(fn () => Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['plan_changed'])))
        ->toThrow(ValueError::class);
});

test('a security event of a plugin is kept once', function () {
    Notification::fake();
    Guardian::registerAccountEvents(PlanAccountEvent::class);
    $user = $this->createUser();

    Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro']);

    expect(array_column(app(ActivityLog::class)->list($user), 'type'))->toBe(['plan_changed']);
});

test('the details of a login are listed with it', function () {
    $user = $this->createUser();
    Guardian::registerLoginMethod('passkey', fn (array $details) => "Logged in with the passkey {$details['passkey']}");

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($user, false, 'passkey', details: ['passkey' => 'Laptop']));

    expect(app(ActivityLog::class)->list($user, null)[0]['description'])->toStartWith('Logged in with the passkey Laptop');
});
