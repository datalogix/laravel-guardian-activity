<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('inertia')]
class AccountEventsControllerTest extends InertiaTestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->basic()->plugin(ActivityPlugin::make())->default()];
    }

    public function test_it_renders_the_events(): void
    {
        Notification::fake();
        $user = $this->createUser();
        Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

        $this->actingAs($user);

        $this->assertPage($this->inertiaGet('/account/activity'), 'Guardian/AccountEvents', [
            'events.0.type' => 'password_changed',
            'events.0.description' => __('Your password was changed'),
            'events.0.failure' => false,
        ]);
    }
}
