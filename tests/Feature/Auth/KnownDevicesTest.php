<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Support\KnownDevices;

class KnownDevicesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    public function test_keeping_the_sign_ins_tracks_the_devices(): void
    {
        $this->assertTrue(KnownDevices::tracks(Fortress::make()->id('app')->plugin(ActivityPlugin::make())));
    }

    public function test_keeping_the_new_devices_tracks_them(): void
    {
        $this->assertTrue(KnownDevices::tracks(Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['new_device']))));
    }

    public function test_keeping_neither_does_not(): void
    {
        $this->assertFalse(KnownDevices::tracks(Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['logout']))));
    }

    public function test_a_sign_in_from_a_new_device_is_listed_so(): void
    {
        $user = $this->createUser();

        app(PostAuthenticationFlow::class)->handle($user, false, 'password');

        $this->assertStringEndsWith('new device', app(ActivityLog::class)->list($user)[0]['description']);
    }
}
