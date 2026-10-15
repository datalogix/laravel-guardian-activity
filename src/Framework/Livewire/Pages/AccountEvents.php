<?php

namespace Datalogix\GuardianActivity\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class AccountEvents extends Page
{
    protected function getViewData(): array
    {
        $user = Guardian::user();

        return [
            'events' => $user instanceof Model ? app(ActivityLog::class)->list($user) : [],
        ];
    }
}
