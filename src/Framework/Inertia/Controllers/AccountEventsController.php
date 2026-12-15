<?php

namespace Datalogix\GuardianActivity\Framework\Inertia\Controllers;

use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Inertia;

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
        $before = $request->integer('before');
        $page = $user instanceof Model
            ? app(ActivityLog::class)->page($user, $before > 0 ? $before : null)
            : ['events' => [], 'next' => null];

        return [
            // Merged: loading the next page with `before` adds its events to those shown.
            'events' => Inertia::merge($page['events']),
            'nextCursor' => $page['next'],
            'updatePasswordUrl' => ActivityPlugin::get()->getUpdatePasswordUrl(),
        ];
    }
}
