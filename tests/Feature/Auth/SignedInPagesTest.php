<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;

class SignedInPagesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->plugin(ActivityPlugin::make())];
    }

    protected function withSignedInLayout(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())->signedInLayout('guardian-tests::app.signed-in')];
    }

    protected function withoutThePage(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(routeAction: false))];
    }

    public function test_the_activity_is_listed_after_the_core_pages(): void
    {
        $links = Guardian::getSignedInPages();

        $this->assertSame(['update-password', 'account-events'], array_column($links, 'page'));
        $this->assertSame(url('/account/activity'), $links[1]['url']);
        $this->assertFalse($links[1]['danger']);
    }

    public function test_the_label_is_translated(): void
    {
        app()->setLocale('pt_BR');

        $this->assertSame('Atividade da conta', Guardian::getSignedInPages()[1]['label']);
    }

    #[WithFortresses('withoutThePage')]
    public function test_the_activity_kept_without_its_page_is_not_listed(): void
    {
        $this->assertSame([], Guardian::getSignedInPages());
    }

    public function test_the_activity_can_leave_the_menu(): void
    {
        $fortress = Guardian::getDefaultFortress()->withoutSignedInPage('account-events');

        $this->assertSame(['update-password'], array_column($fortress->getSignedInPages(), 'page'));
        $this->assertTrue($fortress->usesSignedInLayout('account-events'));
    }

    #[WithFortresses('withSignedInLayout')]
    public function test_the_page_uses_the_signed_in_layout(): void
    {
        $this->actingAs($this->createUser());

        $this->get('/account/activity')->assertOk()->assertSee('app signed-in layout');
    }
}
