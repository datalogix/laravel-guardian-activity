<?php

namespace Datalogix\GuardianActivity\Support\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianPluginKit\Support\AuthenticatableType;
use Datalogix\GuardianPluginKit\Support\Concerns\ForgetsUsers;
use Datalogix\GuardianPluginKit\Support\DeviceName;
use Datalogix\GuardianPluginKit\Support\HumanTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The activity of the accounts, kept in the `account_events` table.
 */
class ActivityLog
{
    use ForgetsUsers;

    protected bool $available = false;

    public function table(): string
    {
        return config('guardian-activity.table') ?? 'account_events';
    }

    public function connectionName(): ?string
    {
        return config('guardian.database_connection');
    }

    protected function query(): Builder
    {
        return DB::connection($this->connectionName())->table($this->table());
    }

    /**
     * Remembered once found, for the request: a missing table is looked for again, as a migration may create it.
     */
    public function isAvailable(): bool
    {
        return $this->available = $this->available || Schema::connection($this->connectionName())->hasTable($this->table());
    }

    public function store(AccountEventRecorded $event): void
    {
        if (! ActivityPlugin::keepsFor($event->fortress, $event->event) || ! $this->isAvailable()) {
            return;
        }

        $this->query()->insert([
            'fortress_id' => $event->fortress->getId(),
            'authenticatable_type' => AuthenticatableType::of($event->user),
            'authenticatable_id' => (string) $event->user->getAuthIdentifier(),
            'type' => $event->event->value,
            'ip_address' => $event->ipAddress,
            // Kept as sent, so the device is named in the language of whoever reads it later.
            'user_agent' => $event->userAgent,
            'details' => $event->details === [] ? null : json_encode($event->details),
            'created_at' => $event->time,
        ]);
    }

    /**
     * In every fortress: they all act on the same account. `withDetails` adds what each was kept with,
     * like who did it for the user: for the application, not for the pages the user sees.
     *
     * @return array<int, array{id: int, type: string, description: string, failure: bool, device: ?string, ip_address: ?string, created_at: ?string, time: ?array{ago: string, at: string}, details?: array<string, mixed>}>
     */
    public function list(Model $user, ?int $limit = 50, bool $withDetails = false): array
    {
        if (! $this->isAvailable()) {
            return [];
        }

        return $this->query()
            ->whereIn('authenticatable_type', AuthenticatableType::candidates($user))
            ->where('authenticatable_id', (string) $user->getAuthIdentifier())
            ->orderByDesc('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get()
            ->map(function (object $row) use ($withDetails) {
                $event = app(EventTypes::class)->accountEvent($row->type);
                $details = json_decode((string) $row->details, true) ?: [];

                return [
                    'id' => (int) $row->id,
                    'type' => $row->type,
                    // `new_device` is added to a sign-in by the known devices of the plugin kit.
                    'description' => ($event?->describe($details) ?? $row->type).(($details['new_device'] ?? false) ? ' · '.__('new device') : ''),
                    'failure' => (bool) $event?->isFailure(),
                    'device' => DeviceName::fromUserAgent($row->user_agent),
                    'ip_address' => $row->ip_address,
                    'created_at' => $row->created_at,
                    'time' => HumanTime::describe($row->created_at),
                    ...($withDetails ? ['details' => $details] : []),
                ];
            })
            ->all();
    }

    public function prune(int $days): int
    {
        if (! $this->isAvailable()) {
            return 0;
        }

        return $this->query()->where('created_at', '<', now()->subDays(max(0, $days)))->delete();
    }
}
