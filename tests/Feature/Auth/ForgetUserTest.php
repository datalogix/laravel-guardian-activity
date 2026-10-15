<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class ForgetUserTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        if ($this->name() === 'test_the_config_turns_it_off') {
            $app['config']->set('guardian.forget_deleted_users', false);
        }
    }

    protected function keptAbout($user): void
    {
        Guardian::recordAccountEvent($user, AccountEvent::LoginSucceeded);
    }

    protected function rowsOf($user): int
    {
        return DB::table(config('guardian-activity.table'))->where('authenticatable_id', (string) $user->getKey())->count();
    }

    public function test_forget_user_deletes_the_activity_of_the_user_only(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $this->keptAbout($user);
        $this->keptAbout($other);

        Guardian::forgetUser($user);

        $this->assertSame(0, $this->rowsOf($user));
        $this->assertSame(1, $this->rowsOf($other));
    }

    public function test_deleting_the_user_forgets_its_activity(): void
    {
        $user = $this->createUser();
        $this->keptAbout($user);

        $user->delete();

        $this->assertSame(0, $this->rowsOf($user));
    }

    public function test_the_config_turns_it_off(): void
    {
        $user = $this->createUser();
        $this->keptAbout($user);

        $user->delete();

        $this->assertSame(1, $this->rowsOf($user));
    }
}
