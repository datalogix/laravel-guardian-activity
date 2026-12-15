<?php

namespace Datalogix\GuardianActivity\Tests\Blade;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default()
            ->emailVerification(isRequired: false)
            ->plugin(ActivityPlugin::make()),
    ]);
});

beforeEach(function () {
    Notification::fake();
});

test('the account activity', function () {
    $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now()]);
    $this->actingAs($user);
    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/activity'), [
        'Account activity',
        'Unknown device',
        'Failed login: wrong password',
        'What happened to your account.',
    ]);

    $this->get('/account/activity')
        ->assertSee('text-red-600', false)
        ->assertDontSee("If you don't recognize something", false)
        ->assertDontSee('Load more')
        ->assertDontSee("Don't recognize something?", false);
});

test('the slots are placed like those of the inertia page', function () {
    $this->actingAs($this->createUser(['email_verified_at' => now()]));
    Guardian::getCurrentOrDefaultFortress()
        ->slot('account-events.before', 'before', livewire: fn () => '<p>slot: before</p>')
        ->slot('account-events.after', 'after', livewire: fn () => '<p>slot: after</p>');

    $this->get('/account/activity')->assertOk()->assertSeeInOrder([
        'What happened to your account.',
        'slot: before',
        'Nothing happened to your account yet.',
        'slot: after',
    ], false);
});
