<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

/**
 * An application that adds a morph map after the activity was kept under the class name.
 */
class MorphTypesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function tearDown(): void
    {
        Relation::morphMap([], merge: false);

        parent::tearDown();
    }

    protected function aliasTheUser(): void
    {
        Relation::morphMap(['user' => User::class]);
    }

    protected function recordAnEvent(User $user): void
    {
        Guardian::getDefaultFortress()->recordAccountEvent($user, AccountEvent::LoginSucceeded);
    }

    public function test_new_rows_keep_the_morph_alias(): void
    {
        $this->aliasTheUser();
        $user = $this->createUser();

        $this->recordAnEvent($user);

        $this->assertSame('user', DB::table('account_events')->value('authenticatable_type'));
    }

    public function test_rows_kept_under_the_class_name_still_count(): void
    {
        $user = $this->createUser();
        $this->recordAnEvent($user);

        $this->aliasTheUser();

        $this->assertCount(1, app(ActivityLog::class)->list($user));
    }
}
