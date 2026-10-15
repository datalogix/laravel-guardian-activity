<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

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

class ActivitySoftDeletedUserTest extends TestCase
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

    public function test_a_soft_deleted_user_keeps_its_activity(): void
    {
        $this->userWithActivity()->delete();

        $this->assertSame(1, DB::table('account_events')->count());
    }

    public function test_a_force_deleted_user_loses_its_activity(): void
    {
        $this->userWithActivity()->forceDelete();

        $this->assertSame(0, DB::table('account_events')->count());
    }

    public function test_a_deletion_rolled_back_keeps_the_activity(): void
    {
        $user = $this->userWithActivity();

        DB::beginTransaction();
        $user->forceDelete();
        DB::rollBack();

        $this->assertSame(1, DB::table('account_events')->count());
    }
}
