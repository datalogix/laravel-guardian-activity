<?php

namespace Datalogix\GuardianActivity\Tests\Concerns;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\DB;

trait ForgetsActivity
{
    protected function keptAbout($user): void
    {
        Guardian::recordAccountEvent($user, AccountEvent::LoggedIn);
    }

    protected function rowsOf($user): int
    {
        return DB::table(config('guardian-activity.tables.account_events'))->where('authenticatable_id', (string) $user->getKey())->count();
    }
}
