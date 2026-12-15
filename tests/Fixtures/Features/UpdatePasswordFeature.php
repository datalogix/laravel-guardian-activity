<?php

namespace Datalogix\GuardianActivity\Tests\Fixtures\Features;

use Closure;
use Datalogix\Guardian\Features\Feature;

/**
 * A page to change the password, as a plugin like the account one gives: found by its page name.
 */
class UpdatePasswordFeature extends Feature
{
    protected function defaultRouteAction(): Closure
    {
        return fn () => 'update password';
    }

    protected function defaultRouteSlug(): string
    {
        return 'settings/password';
    }

    protected function defaultRouteName(): string
    {
        return 'settings.password';
    }

    protected function defaultResponse(): string
    {
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    protected function page(): string
    {
        return 'update-password';
    }

    public function registerRoutes(): void
    {
        $this->registerRoute('get', $this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
