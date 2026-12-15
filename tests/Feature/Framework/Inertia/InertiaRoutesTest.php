<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\GuardianActivity\Framework\Inertia\Controllers\AccountEventsController;
use Illuminate\Support\Facades\Route;

test('the page route points to its inertia controller', function () {
    expect(Route::getRoutes()->getByName('auth.account.activity')->getActionName())->toBe(AccountEventsController::class);
});

test('the page component is named after the prefix and the page', function () {
    expect(app(InertiaAdapter::class)->componentFor('account-events', Fortress::make()->inertia()))->toBe('Guardian/AccountEvents');
});
