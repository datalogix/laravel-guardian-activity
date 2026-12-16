<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->basic()->plugin(ActivityPlugin::make())->default()]);
});

it('renders the events', function () {
    Notification::fake();
    $user = $this->createUser();
    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    $this->actingAs($user);

    $this->assertInertiaPage($this->inertiaGet('/account/activity'), 'Guardian/AccountEvents', [
        'events.0.type' => 'password_changed',
        'events.0.description' => AccountEvent::PasswordChanged->describe(),
        'events.0.failure' => false,
    ]);
});

test('the next page is merged into the events shown', function () {
    Notification::fake();
    $user = $this->createUser();

    for ($i = 0; $i < 51; $i++) {
        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);
    }

    $this->actingAs($user);
    $next = app(ActivityLog::class)->page($user)['next'];

    $first = $this->inertiaGet('/account/activity');
    $this->assertInertiaPage($first, 'Guardian/AccountEvents', ['nextCursor' => $next]);
    expect($first->json('props.events'))->toHaveCount(50);
    expect($first->json('mergeProps'))->toContain('events');

    $second = $this->get("/account/activity?before={$next}", [
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'Guardian/AccountEvents',
        'X-Inertia-Partial-Data' => 'events,nextCursor',
    ]);
    $this->assertInertiaPage($second, 'Guardian/AccountEvents', ['nextCursor' => null]);
    expect($second->json('props.events'))->toHaveCount(1);
    expect($second->json('props.events.0.id'))->toBeLessThan($next);
});

test('any before from the query string loads one page at most', function () {
    Notification::fake();
    $user = $this->createUser();

    for ($i = 0; $i < 51; $i++) {
        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);
    }

    $this->actingAs($user);

    foreach ([PHP_INT_MAX, 0, -1, 'all'] as $before) {
        expect($this->inertiaGet('/account/activity?before='.$before)->json('props.events'))->toHaveCount(50);
    }
});

test('without a page to change the password there is no link', function () {
    $this->actingAs($this->createUser());

    $this->assertInertiaPage($this->inertiaGet('/account/activity'), 'Guardian/AccountEvents', ['updatePasswordUrl' => null]);
});

test('a user outside the database has no events', function () {
    $this->actingAs(new GenericUser(['id' => 1, 'password' => '']));

    $this->assertInertiaPage($this->inertiaGet('/account/activity'), 'Guardian/AccountEvents', [
        'events' => [],
        'nextCursor' => null,
    ]);
});
