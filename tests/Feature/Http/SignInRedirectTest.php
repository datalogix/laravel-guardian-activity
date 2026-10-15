<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;

class SignInRedirectTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    public function test_a_guest_is_sent_to_the_login(): void
    {
        $this->get('/account/activity')->assertRedirect(url('/login'));
    }
}
