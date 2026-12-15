<?php

namespace Datalogix\GuardianActivity\Support\Prunables;

use Datalogix\Guardian\Contracts\Prunable;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;

class AccountEventsPrunable implements Prunable
{
    public function prune(array $fortresses, ?int $days = null): int
    {
        return app(ActivityLog::class)->prune($days ?? (int) (config('guardian-activity.prune.account_events_days') ?? 90));
    }

    public function describeCount(int $count): string
    {
        return "{$count} account event(s)";
    }
}
