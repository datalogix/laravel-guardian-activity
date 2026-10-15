<?php

namespace Datalogix\GuardianActivity\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AccountEventsController extends PageController
{
    protected static function page(): string
    {
        return 'account-events';
    }

    public static function endpoints(): array
    {
        return [];
    }

    protected function props(Request $request): array
    {
        $user = Guardian::user();

        return [
            'events' => $user instanceof Model ? app(ActivityLog::class)->list($user) : [],
        ];
    }
}
