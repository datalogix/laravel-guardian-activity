<?php

namespace Datalogix\GuardianActivity\Support\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Support\Database\AuthenticatableType;
use Datalogix\Guardian\Support\Database\ForgetsUsers;
use Datalogix\Guardian\Support\Database\HasTable;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Support\HumanTime;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Support\Requests\DeviceName;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\GuardianActivity\ActivityPlugin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

/**
 * The activity of the accounts, kept in the `guardian_account_events` table.
 */
class ActivityLog
{
    use ForgetsUsers, HasTable;

    public function table(): string
    {
        return config('guardian-activity.tables.account_events') ?? 'guardian_account_events';
    }

    public function store(AccountEventRecorded $event): void
    {
        if (! ActivityPlugin::keepsFor($event->fortress, $event->type) || ! $this->isAvailable()) {
            return;
        }

        $mode = ActivityPlugin::for($event->fortress)->getIpAddress();

        $this->query()->insert([
            'fortress_id' => $event->fortress->getId(),
            'authenticatable_type' => AuthenticatableType::of($event->user),
            'authenticatable_id' => UserAttributes::keyOf($event->user),
            'type' => $event->type->value,
            'ip_address' => $mode === false ? null : $mode->apply($event->ipAddress),
            // Kept as sent, so the device is named in the language of whoever reads it later.
            'user_agent' => $event->userAgent,
            // Of the request recording it, when it is the one the event came from.
            'location' => $mode !== false && $event->ipAddress !== null && $event->ipAddress === RequestOrigin::ip() ? IpLocation::current() : null,
            'details' => $event->details === [] ? null : json_encode($event->details),
            'created_at' => $event->occurredAt,
        ]);
    }

    /**
     * In every fortress: they all act on the same account. `withDetails` adds what each was kept with,
     * like who did it for the user: for the application, not for the pages the user sees. `before` and
     * `since` take the id of an event, for those older than it, or as old as it and newer.
     *
     * @return array<int, array{id: int, type: string, description: string, failure: bool, device: ?string, ip_address: ?string, location: ?string, created_at: ?string, time: ?array{ago: string, at: string}, details?: array<string, mixed>}>
     */
    public function list(Model $user, ?int $limit = 50, bool $withDetails = false, ?int $before = null, ?int $since = null): array
    {
        if (! $this->isAvailable()) {
            return [];
        }

        return $this->of($user)
            ->when($before !== null, fn ($query) => $query->where('id', '<', $before))
            ->when($since !== null, fn ($query) => $query->where('id', '>=', $since))
            ->orderByDesc('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get()
            ->map(function (object $row) use ($withDetails): array {
                $event = app(EventTypes::class)->getAccountEvent($row->type);
                $details = json_decode((string) $row->details, true) ?: [];

                return [
                    'id' => (int) $row->id,
                    'type' => $row->type,
                    // `new_device` is added to a login by the devices plugin.
                    'description' => ($event?->describe($details) ?? $row->type).(($details['new_device'] ?? false) ? ' · '.__('new device') : ''),
                    'failure' => (bool) $event?->isFailure(),
                    'device' => DeviceName::fromUserAgent($row->user_agent),
                    'ip_address' => $row->ip_address,
                    'location' => $row->location,
                    'created_at' => $row->created_at,
                    'time' => app(HumanTime::class)->describe($row->created_at),
                    ...($withDetails ? ['details' => $details] : []),
                ];
            })
            ->all();
    }

    /**
     * Newest first, `perPage` at a time, by id: an event kept meanwhile doesn't shift the pages. `next` is the
     * `before` of the following page, null on the last one.
     *
     * @return array{events: array<int, array<string, mixed>>, next: ?int}
     */
    public function page(Model $user, ?int $before = null, int $perPage = 50): array
    {
        $events = $this->list($user, $perPage + 1, before: $before);
        $more = count($events) > $perPage;
        $events = array_slice($events, 0, $perPage);

        return ['events' => $events, 'next' => $more && $events !== [] ? $events[array_key_last($events)]['id'] : null];
    }

    public function hasOlder(Model $user, int $before): bool
    {
        return $this->isAvailable() && $this->of($user)->where('id', '<', $before)->exists();
    }

    protected function of(Model $user): Builder
    {
        return $this->query()
            ->whereIn('authenticatable_type', AuthenticatableType::candidates($user))
            ->where('authenticatable_id', UserAttributes::keyOf($user));
    }

    /**
     * In batches by id: one delete of a large table would lock it, and grow the log of the database, for long.
     */
    public function prune(int $days, int $batchSize = 1000): int
    {
        if (! $this->isAvailable()) {
            return 0;
        }

        $cutoff = now()->subDays(max(0, $days));
        $batchSize = max(1, $batchSize);
        $pruned = 0;

        do {
            $ids = $this->query()->where('created_at', '<', $cutoff)->orderBy('id')->limit($batchSize)->pluck('id')->all();

            if ($ids !== []) {
                $pruned += $this->query()->whereIn('id', $ids)->delete();
            }
        } while (count($ids) === $batchSize);

        return $pruned;
    }
}
