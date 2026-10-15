<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Support\Facades\DB;

class ActivityDataTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        if ($this->name() === 'test_deleting_the_user_keeps_its_activity_when_the_config_says_so') {
            $app['config']->set('guardian.forget_deleted_users', false);
        }
    }

    protected function kept(User $user, AccountEvent $event = AccountEvent::LoginSucceeded): void
    {
        Guardian::recordAccountEvent($user, $event);
    }

    protected function rowsOf(User $user): int
    {
        return DB::table('account_events')->where('authenticatable_id', (string) $user->getKey())->count();
    }

    public function test_the_export_has_the_activity_of_the_user_without_ids_or_times(): void
    {
        $user = $this->createUser();
        $this->kept($user, AccountEvent::LoginFailed);
        $this->kept($this->createUser(), AccountEvent::PasswordChanged);

        event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $user));
        $data = $collecting->sections;

        $this->assertSame(['login_failed'], array_column($data['activity'], 'type'));
        $this->assertArrayNotHasKey('id', $data['activity'][0]);
        $this->assertArrayNotHasKey('time', $data['activity'][0]);
        $this->assertArrayHasKey('created_at', $data['activity'][0]);
    }

    public function test_the_export_has_an_empty_activity_when_nothing_was_kept(): void
    {
        event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $this->createUser()));
        $data = $collecting->sections;

        $this->assertSame([], $data['activity']);
    }

    public function test_forgetting_the_user_deletes_its_activity_only(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $this->kept($user);
        $this->kept($other);

        Guardian::forgetUser($user);

        $this->assertSame(0, $this->rowsOf($user));
        $this->assertSame(1, $this->rowsOf($other));
    }

    public function test_deleting_the_user_forgets_its_activity(): void
    {
        $user = $this->createUser();
        $this->kept($user);

        $user->delete();

        $this->assertSame(0, $this->rowsOf($user));
    }

    public function test_deleting_the_user_keeps_its_activity_when_the_config_says_so(): void
    {
        $user = $this->createUser();
        $this->kept($user);

        $user->delete();

        $this->assertSame(1, $this->rowsOf($user));
    }
}
