<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Support;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\RequestOrigin;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\TestCase;
use Illuminate\Support\Facades\Notification;

class RequestOriginTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    public function test_the_console_keeps_no_ip_address_or_device(): void
    {
        Notification::fake();
        RequestOrigin::markAsConsole($this->app['request']);
        $user = $this->createUser();

        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

        $event = app(ActivityLog::class)->list($user)[0];
        $this->assertNull($event['ip_address']);
        $this->assertNull($event['device']);
    }
}
