<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Enums\PlanAccountEvent;
use Illuminate\Support\Facades\Notification;
use ValueError;

class EventTypesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    public function test_an_event_of_a_plugin_is_kept_and_listed(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $user = $this->createUser();

        Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro']);

        $this->assertSame('Plan changed to pro', app(ActivityLog::class)->list($user)[0]['description']);
    }

    public function test_the_recommended_events_of_a_plugin_are_kept_by_default(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $fortress = Guardian::getDefaultFortress();

        $this->assertTrue(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PlanChanged));
        $this->assertFalse(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PaymentFailed));
    }

    public function test_events_of_a_plugin_are_chosen_by_value(): void
    {
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $fortress = Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['payment_failed']));

        $this->assertTrue(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PaymentFailed));
        $this->assertFalse(ActivityPlugin::keepsFor($fortress, PlanAccountEvent::PlanChanged));
    }

    public function test_an_unknown_value_fails(): void
    {
        $this->expectException(ValueError::class);

        Fortress::make()->id('app')->plugin(ActivityPlugin::make(only: ['plan_changed']));
    }

    public function test_a_security_event_of_a_plugin_is_kept_once(): void
    {
        Notification::fake();
        Guardian::registerAccountEvents(PlanAccountEvent::class);
        $user = $this->createUser();

        Guardian::getDefaultFortress()->recordAccountEvent($user, PlanAccountEvent::PlanChanged, ['plan' => 'pro']);

        $this->assertSame(['plan_changed'], array_column(app(ActivityLog::class)->list($user), 'type'));
    }

    public function test_the_details_of_a_sign_in_are_listed_with_it(): void
    {
        $user = $this->createUser();
        Guardian::registerSignInMethod('passkey', fn (array $details) => "Signed in with the passkey {$details['passkey']}");

        app(PostAuthenticationFlow::class)->handle($user, false, 'passkey', details: ['passkey' => 'Laptop']);

        $this->assertStringStartsWith('Signed in with the passkey Laptop', app(ActivityLog::class)->list($user, null)[0]['description']);
    }
}
