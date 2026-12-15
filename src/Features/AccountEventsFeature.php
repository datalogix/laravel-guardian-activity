<?php

namespace Datalogix\GuardianActivity\Features;

use Datalogix\Guardian\Features\Feature;

class AccountEventsFeature extends Feature
{
    protected function defaultRouteSlug(): string
    {
        return 'account/activity';
    }

    protected function defaultRouteName(): string
    {
        return 'auth.account.activity';
    }

    protected function defaultResponse(): string
    {
        return '';
    }

    protected function defaultMaxAttempts(): int|false
    {
        return false;
    }

    public function usesAuthenticatedLayout(): bool
    {
        return true;
    }

    protected function page(): string
    {
        return 'account-events';
    }

    public function registerRoutes(): void
    {
        $this->registerPageRoute($this->getRouteSlug(), $this->fortress->getAuthenticatedMiddleware());
    }
}
