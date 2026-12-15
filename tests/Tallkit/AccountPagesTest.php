<?php

namespace Datalogix\GuardianActivity\Tests\Tallkit;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\HumanTime;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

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
        'Failed login: wrong password',
        'What happened to your account.',
    ], ['127.0.0.1']);

    $this->get('/account/activity')
        ->assertDontSee("If you don't recognize something", false)
        ->assertDontSee('Load more')
        ->assertDontSee("Don't recognize something?", false);
});

test('the time of an event is shown in the time zone of the reader', function () {
    $this->travelTo('2026-11-16 17:05:00');
    $user = $this->createUser(['email_verified_at' => now()]);
    $this->actingAs($user);
    Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);
    $this->app->afterResolving(HumanTime::class, fn (HumanTime $time) => $time->timezoneUsing(fn (): string => 'America/Sao_Paulo'));

    $this->get('/account/activity')
        ->assertOk()
        ->assertSee('wire:key="account-event-', false)
        ->assertSee('title="November 16, 2026 2:05 PM"', false);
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
