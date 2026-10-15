<?php

namespace Datalogix\GuardianActivity\Tests\Tallkit;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;

#[Group('tallkit')]
class AccountPagesTest extends TallkitTestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->product()->default()
                ->emailVerification(isRequired: false)
                ->plugin(ActivityPlugin::make()),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_account_activity(): void
    {
        $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now()]);
        $this->actingAs($user);
        Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);

        $this->assertRendersInBothLanguages(fn () => $this->get('/account/activity'), [
            'Account activity',
            'IP address',
            'Failed sign-in: wrong password',
        ]);
    }
}
