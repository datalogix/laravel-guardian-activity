<?php

namespace Datalogix\GuardianActivity;

use BackedEnum;
use Closure;
use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\GuardianActivity\Enums\IpAddressMode;
use Datalogix\GuardianActivity\Exceptions\ActivityConfigurationException;
use Datalogix\GuardianActivity\Features\AccountEventsFeature;
use Datalogix\GuardianActivity\Framework\Inertia\Controllers\AccountEventsController;
use Datalogix\GuardianActivity\Framework\Livewire\Pages\AccountEvents;
use Datalogix\GuardianActivity\Support\Prunables\AccountEventsPrunable;

/**
 * Keeps what happens to the accounts of a fortress, and lists it to each user on a page: one instance each,
 * made with `ActivityPlugin::make(...)`.
 */
class ActivityPlugin extends AbstractPlugin
{
    /**
     * @var array<int, AccountEventType>|null
     */
    protected ?array $only = null;

    /**
     * @var array<int, AccountEventType>|null
     */
    protected ?array $except = null;

    protected IpAddressMode|false $ipAddress = IpAddressMode::Full;

    public function getId(): string
    {
        return 'activity';
    }

    /**
     * Whether the fortress keeps this event.
     */
    public static function keepsFor(Fortress $fortress, AccountEventType $event): bool
    {
        return static::enabledFor($fortress) && static::for($fortress)->keeps($event);
    }

    protected function setUp(Fortress $fortress): void
    {
        Guardian::registerPages(Framework::Livewire, ['account-events' => AccountEvents::class]);
        Guardian::registerPages(Framework::Inertia, ['account-events' => AccountEventsController::class]);

        $fortress->feature(AccountEventsFeature::class);

        // The page is on with the plugin: `accountEvents: false` keeps the activity without it.
        $this->getAccountEventsFeature()->configure();

        $fortress
            ->authenticatedPage('account-events', 'Account activity', order: 60)
            ->migration(dirname(__DIR__).'/database/migrations/2026_01_01_000200_create_account_events_table.php')
            ->prunable('account-events', AccountEventsPrunable::class);
    }

    /**
     * The logins from a new device are recorded only by the devices plugin, which may not be installed.
     */
    public function validate(Fortress $fortress): void
    {
        $newDevice = app(EventTypes::class)->getAccountEvent('logged_in_from_new_device');

        if ($newDevice instanceof AccountEventType && $this->keeps($newDevice) && ! $fortress->hasPlugin('devices')) {
            throw ActivityConfigurationException::newDevicesWithoutTracking($fortress->getId());
        }
    }

    /**
     * Only what is passed changes: calling it again keeps the rest. `only` and `except` take the place of
     * those of `guardian-activity`; without either, the recommended events are kept.
     *
     * @param  string|Closure|array<int, string>|false|null  $accountEventsRouteAction
     * @param  list<string>|null  $accountEventsAliases
     * @param  array<int, AccountEventType|string>|null  $only
     * @param  array<int, AccountEventType|string>|null  $except
     */
    public function configure(
        ?bool $accountEvents = null,
        string|Closure|array|false|null $accountEventsRouteAction = null,
        ?string $accountEventsRouteSlug = null,
        ?string $accountEventsRouteName = null,
        BackedEnum|string|null $accountEventsLayout = null,
        ?array $accountEventsAliases = null,
        ?array $only = null,
        ?array $except = null,
        IpAddressMode|string|false|null $ipAddress = null,
    ): static {
        $this->configureFeature($this->getAccountEventsFeature(), $accountEvents, $accountEventsRouteAction, $accountEventsRouteSlug, $accountEventsRouteName, layout: $accountEventsLayout, aliases: $accountEventsAliases);

        $this->only = $only === null ? $this->only : $this->toAccountEvents($only);
        $this->except = $except === null ? $this->except : $this->toAccountEvents($except);
        $this->ipAddress = match (true) {
            is_string($ipAddress) => IpAddressMode::tryFrom($ipAddress) ?? throw ActivityConfigurationException::unknownIpAddressMode($this->fortress->getId(), $ipAddress),
            default => $ipAddress ?? $this->ipAddress,
        };

        return $this;
    }

    public function keeps(AccountEventType $event): bool
    {
        $only = $this->only ?? $this->configured('only') ?? array_values(array_filter(app(EventTypes::class)->accountEvents(), fn (AccountEventType $event): bool => $event->isKeptByDefault()));
        $except = $this->except ?? $this->configured('except') ?? [];

        return in_array($event, $only, true) && ! in_array($event, $except, true);
    }

    public function getIpAddress(): IpAddressMode|false
    {
        return $this->ipAddress;
    }

    /**
     * @return array<int, AccountEventType>|null
     */
    protected function configured(string $key): ?array
    {
        $events = config("guardian-activity.{$key}");

        return is_array($events) ? $this->toAccountEvents($events) : null;
    }

    /**
     * @param  array<int, AccountEventType|string>  $events
     * @return array<int, AccountEventType>
     */
    protected function toAccountEvents(array $events): array
    {
        return array_map(fn (AccountEventType|string $event) => app(EventTypes::class)->accountEventFrom($event), array_values($events));
    }

    public function getAccountEventsFeature(): AccountEventsFeature
    {
        return $this->fortress->getFeature(AccountEventsFeature::class);
    }

    public function getAccountEventsUrl(): ?string
    {
        return $this->getAccountEventsFeature()->getUrl();
    }

    /**
     * Of the page that changes the password of a logged-in user, when a plugin gives the fortress one: found
     * by its page name, so no plugin is required for it.
     */
    public function getUpdatePasswordUrl(): ?string
    {
        $feature = $this->fortress->findFeatureByPage('update-password');

        return $feature?->isEnabled() ? $feature->getUrl() : null;
    }
}
