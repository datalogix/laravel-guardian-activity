<?php

namespace Datalogix\GuardianActivity\Tests\Tallkit;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Fixtures\Features\UpdatePasswordFeature;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(function (): array {
        $fortress = Fortress::make()->product()->default()
            ->emailVerification(isRequired: false)
            ->feature(UpdatePasswordFeature::class)
            ->plugin(ActivityPlugin::make());
        $fortress->getFeature(UpdatePasswordFeature::class)->configure();

        return [$fortress];
    });
});

beforeEach(function () {
    Notification::fake();
});

test('more events and the page to change the password', function () {
    $user = $this->createUser(['email' => 'me@example.com', 'email_verified_at' => now()]);
    $this->actingAs($user);

    foreach (range(1, 51) as $i) {
        Guardian::recordAccountEvent($user, AccountEvent::LoginFailed);
    }

    $this->assertRendersInBothLanguages(fn () => $this->get('/account/activity'), [
        'Load more',
        "Don't recognize something?",
        'Change your password',
    ], [url('/settings/password'), 'loadMore']);

    // In the section, after the list.
    $this->get('/account/activity')->assertSeeInOrder(['Failed login: wrong password', 'Load more', '</section>'], false);
});
