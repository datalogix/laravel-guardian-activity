<?php

namespace Datalogix\GuardianActivity\Tests\Concerns;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\DB;

trait KeepsAccountEvents
{
    protected function fortress(): Fortress
    {
        return Guardian::getCurrentOrDefaultFortress();
    }

    protected function record(AccountEvent $event): void
    {
        $this->fortress()->recordAccountEvent($this->createUser(), $event);
    }

    /**
     * @return array<int, string>
     */
    protected function types(): array
    {
        return DB::table('guardian_account_events')->orderBy('id')->pluck('type')->all();
    }

    protected function migrationPaths(): string
    {
        return implode('|', $this->loadedMigrations());
    }
}
