<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\GuardianActivity\ActivityPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

function kept(User $user, AccountEvent $event = AccountEvent::LoggedIn): void
{
    Guardian::recordAccountEvent($user, $event);
}

test('the export has the activity of the user without ids or times', function () {
    $user = $this->createUser();
    kept($user, AccountEvent::LoginFailed);
    kept($this->createUser(), AccountEvent::PasswordChanged);

    event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $user));
    $data = $collecting->sections();

    expect(array_column($data['activity'], 'type'))->toBe(['login_failed']);
    expect($data['activity'][0])->not->toHaveKey('id');
    expect($data['activity'][0])->not->toHaveKey('time');
    expect($data['activity'][0])->toHaveKey('created_at');
});

test('the export has an empty activity when nothing was kept', function () {
    event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $this->createUser()));
    $data = $collecting->sections();

    expect($data['activity'])->toBe([]);
});
