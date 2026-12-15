<?php

namespace Datalogix\GuardianActivity\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class AccountEvents extends Page
{
    /**
     * The oldest event shown once older ones were loaded: the page shows it and every newer one, so a
     * render keeps what was loaded without sending the events back and forth.
     */
    public ?int $since = null;

    public function loadMore(): void
    {
        $user = Guardian::user();
        $next = $this->getViewData()['next'];

        if (! $user instanceof Model || $next === null) {
            return;
        }

        $older = app(ActivityLog::class)->page($user, $next)['events'];

        if ($older !== []) {
            $this->since = $older[array_key_last($older)]['id'];
        }
    }

    protected function getViewData(): array
    {
        $user = Guardian::user();
        $links = ['updatePasswordUrl' => ActivityPlugin::get()->getUpdatePasswordUrl()];

        if (! $user instanceof Model) {
            return ['events' => [], 'next' => null, ...$links];
        }

        $log = app(ActivityLog::class);

        if ($this->since === null) {
            ['events' => $events, 'next' => $next] = $log->page($user);
        } else {
            $events = $log->list($user, null, since: $this->since);
            $next = $events !== [] && $log->hasOlder($user, $this->since) ? $this->since : null;
        }

        return ['events' => $events, 'next' => $next, ...$links];
    }
}
