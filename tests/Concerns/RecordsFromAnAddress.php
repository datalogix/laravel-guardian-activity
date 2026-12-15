<?php

namespace Datalogix\GuardianActivity\Tests\Concerns;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\DB;

trait RecordsFromAnAddress
{
    protected function recordFrom(string $ip): object
    {
        $this->app['request']->server->set('REMOTE_ADDR', $ip);
        Guardian::recordAccountEvent($this->createUser(), AccountEvent::PasswordChanged);

        return DB::table('guardian_account_events')->first();
    }
}
