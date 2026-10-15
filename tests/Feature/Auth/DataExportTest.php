<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;

class DataExportTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    public function test_the_export_gives_the_activity_without_its_ids(): void
    {
        $user = $this->createUser();
        Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);

        event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $user));
        $data = $collecting->sections;

        $this->assertContains('login_failed', array_column($data['activity'], 'type'));
        $this->assertArrayNotHasKey('id', $data['activity'][0]);
        $this->assertArrayNotHasKey('time', $data['activity'][0]);
    }
}
