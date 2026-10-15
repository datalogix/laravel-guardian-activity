<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\GuardianActivity\Framework\Inertia\Controllers\AccountEventsController;
use Illuminate\Support\Facades\Route;

class InertiaRoutesTest extends InertiaTestCase
{
    public function test_the_page_route_points_to_its_inertia_controller(): void
    {
        $this->assertSame(AccountEventsController::class, Route::getRoutes()->getByName('auth.account.activity')->getActionName());
    }

    public function test_the_page_component_is_named_after_the_prefix_and_the_page(): void
    {
        $this->assertSame('Guardian/AccountEvents', InertiaAdapter::component('account-events', Fortress::make()->inertia()));
    }
}
