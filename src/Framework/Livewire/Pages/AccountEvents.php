<?php

namespace Datalogix\GuardianActivity\Framework\Livewire\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

class AccountEvents extends Page
{
    /**
     * The most events the page shows: each render lists all it loaded, so loading more stops there.
     */
    public const MAX_EVENTS = 500;

    /**
     * The oldest event shown once older ones were loaded: the page shows it and every newer one, so a
     * render keeps what was loaded without sending the events back and forth. Only `loadMore()` moves it.
     */
    #[Locked]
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
            $events = $log->list($user, static::MAX_EVENTS, since: $this->since);
            $next = $events !== [] && count($events) < static::MAX_EVENTS && $log->hasOlder($user, $this->since) ? $this->since : null;
        }

        return ['events' => $events, 'next' => $next, ...$links];
    }
}
