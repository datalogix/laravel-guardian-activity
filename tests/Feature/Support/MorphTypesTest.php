<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

use function Orchestra\Testbench\Pest\defineEnvironment;

// An application that adds a morph map after the activity was kept under the class name.

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

afterEach(function () {
    Relation::morphMap([], merge: false);
});

function aliasTheUser(): void
{
    Relation::morphMap(['user' => User::class]);
}

function recordAnEvent(User $user): void
{
    Guardian::getDefaultFortress()->recordAccountEvent($user, AccountEvent::LoggedIn);
}

test('new rows keep the morph alias', function () {
    aliasTheUser();
    $user = $this->createUser();

    recordAnEvent($user);

    expect(DB::table('guardian_account_events')->value('authenticatable_type'))->toBe('user');
});

test('rows kept under the class name still count', function () {
    $user = $this->createUser();
    recordAnEvent($user);

    aliasTheUser();

    expect(app(ActivityLog::class)->list($user))->toHaveCount(1);
});
