<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Framework\Livewire\Pages\AccountEvents;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

beforeEach(function () {
    Notification::fake();
});

function userWithEvents(int $count): User
{
    $user = test()->createUser();

    for ($i = 0; $i < $count; $i++) {
        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);
    }

    return $user;
}

test('a page tells where the next one starts', function () {
    $user = userWithEvents(5);
    $log = app(ActivityLog::class);

    $first = $log->page($user, perPage: 2);
    $second = $log->page($user, $first['next'], 2);
    $last = $log->page($user, $second['next'], 2);

    $ids = array_column($log->list($user, null), 'id');
    expect(array_column($first['events'], 'id'))->toBe(array_slice($ids, 0, 2));
    expect(array_column($second['events'], 'id'))->toBe(array_slice($ids, 2, 2));
    expect(array_column($last['events'], 'id'))->toBe(array_slice($ids, 4));
    expect($last['next'])->toBeNull();
});

test('a full last page has no next one', function () {
    $user = userWithEvents(2);

    expect(app(ActivityLog::class)->page($user, perPage: 2)['next'])->toBeNull();
});

test('an event kept meanwhile does not shift the pages', function () {
    $user = userWithEvents(3);
    $log = app(ActivityLog::class);
    $first = $log->page($user, perPage: 2);

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    expect(array_column($log->page($user, $first['next'], 2)['events'], 'id'))->toBe([array_column($log->list($user, null), 'id')[3]]);
});

test('the page shows fifty and where the next ones start', function () {
    $user = userWithEvents(51);
    $this->actingAs($user);

    $next = app(ActivityLog::class)->page($user)['next'];

    $this->get('/account/activity')->assertOk()->assertSee("next: {$next}");
})->group('livewire');

test('loading more keeps the events shown', function () {
    $user = userWithEvents(51);
    $this->actingAs($user);

    $component = Livewire::test(AccountEvents::class)
        ->assertViewHas('events', fn (array $events) => count($events) === 50)
        ->call('loadMore');

    $component
        ->assertViewHas('events', fn (array $events) => count($events) === 51)
        ->assertViewHas('next', null);
})->group('livewire');

test('events kept after the page opened are shown with the older ones', function () {
    $user = userWithEvents(51);
    $this->actingAs($user);
    $component = Livewire::test(AccountEvents::class);

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    $component->call('loadMore')->assertViewHas('events', fn (array $events) => count($events) === 52);
})->group('livewire');

test('the oldest event shown cannot be sent by the browser', function () {
    // It would load the whole log on every render.
    $this->actingAs(userWithEvents(1));

    expect(fn () => Livewire::test(AccountEvents::class)->set('since', 1))->toThrow(CannotUpdateLockedPropertyException::class);
})->group('livewire');

test('loading more stops at the most events the page shows', function () {
    $user = userWithEvents(1);
    $row = (array) DB::table('guardian_account_events')->first();
    unset($row['id']);

    // Copies of it, inserted at once: recording each would take long.
    foreach (array_chunk(array_fill(0, AccountEvents::MAX_EVENTS + 50, $row), 100) as $rows) {
        DB::table('guardian_account_events')->insert($rows);
    }

    $this->actingAs($user);
    $component = Livewire::test(AccountEvents::class);

    for ($loaded = 50; $loaded < AccountEvents::MAX_EVENTS; $loaded += 50) {
        $component->call('loadMore');
    }

    $component
        ->assertViewHas('events', fn (array $events) => count($events) === AccountEvents::MAX_EVENTS)
        ->assertViewHas('next')
        ->call('loadMore')
        ->assertViewHas('events', fn (array $events) => count($events) === AccountEvents::MAX_EVENTS);
})->group('livewire');

test('without its table nothing is listed or pruned', function () {
    $user = userWithEvents(1);
    Schema::drop('guardian_account_events');
    // A new instance: the one of the request remembers the table it found.
    $log = new ActivityLog;

    expect($log->list($user))->toBe([]);
    expect($log->prune(0))->toBe(0);
});

test('the page shows nothing without a user of the database', function () {
    $this->actingAs(new GenericUser(['id' => 1]));

    Livewire::test(AccountEvents::class)
        ->assertViewHas('events', [])
        ->assertViewHas('next')
        ->call('loadMore')
        ->assertViewHas('events', []);
})->group('livewire');
