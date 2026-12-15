<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\SoftDeletingUser;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.users.model', SoftDeletingUser::class);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

beforeEach(function () {
    Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
});

function softDeletingUserWithActivity(): SoftDeletingUser
{
    $user = SoftDeletingUser::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);

    Guardian::recordAccountEvent($user, AccountEvent::LoggedIn);

    return $user;
}

function keptRows(): int
{
    return DB::table(config('guardian-activity.tables.account_events'))->count();
}

test('a soft deleted user keeps its activity', function () {
    $user = softDeletingUserWithActivity();

    $user->delete();

    expect(keptRows())->toBe(1);
});

test('a force deleted user loses its activity', function () {
    $user = softDeletingUserWithActivity();

    $user->forceDelete();

    expect(keptRows())->toBe(0);
});

test('a deletion rolled back keeps its activity', function () {
    $user = softDeletingUserWithActivity();

    DB::beginTransaction();
    $user->forceDelete();
    DB::rollBack();

    expect(keptRows())->toBe(1);
});
