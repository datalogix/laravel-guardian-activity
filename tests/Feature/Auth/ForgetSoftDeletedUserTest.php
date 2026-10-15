<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Fixtures\SoftDeletingUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ForgetSoftDeletedUserTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('auth.providers.users.model', SoftDeletingUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
    }

    protected function userWithActivity(): SoftDeletingUser
    {
        $user = SoftDeletingUser::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);

        Guardian::recordAccountEvent($user, AccountEvent::LoginSucceeded);

        return $user;
    }

    protected function rows(): int
    {
        return DB::table(config('guardian-activity.table'))->count();
    }

    public function test_a_soft_deleted_user_keeps_its_activity(): void
    {
        $user = $this->userWithActivity();

        $user->delete();

        $this->assertSame(1, $this->rows());
    }

    public function test_a_force_deleted_user_loses_its_activity(): void
    {
        $user = $this->userWithActivity();

        $user->forceDelete();

        $this->assertSame(0, $this->rows());
    }

    public function test_a_deletion_rolled_back_keeps_its_activity(): void
    {
        $user = $this->userWithActivity();

        DB::beginTransaction();
        $user->forceDelete();
        DB::rollBack();

        $this->assertSame(1, $this->rows());
    }
}
