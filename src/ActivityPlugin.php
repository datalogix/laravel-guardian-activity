<?php

namespace Datalogix\GuardianActivity;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\GuardianActivity\Features\AccountEventsFeature;
use Datalogix\GuardianActivity\Framework\Inertia\Controllers\AccountEventsController;
use Datalogix\GuardianActivity\Framework\Livewire\Pages\AccountEvents;
use Datalogix\GuardianActivity\Support\Prunables\AccountEventsPrunable;
use Datalogix\GuardianPluginKit\AbstractPlugin;
use Datalogix\GuardianPluginKit\Enums\DeviceAccountEvent;
use Datalogix\GuardianPluginKit\Support\KnownDevices;

/**
 * Keeps what happens to the accounts of a fortress, and lists it to each user on a page: one instance each,
 * made with `ActivityPlugin::make(...)`.
 */
class ActivityPlugin extends AbstractPlugin
{
    protected Fortress $fortress;

    /**
     * @var array<string, mixed>
     */
    protected array $options;

    /**
     * @var array<int, AccountEventType>|null
     */
    protected ?array $only = null;

    /**
     * @var array<int, AccountEventType>|null
     */
    protected ?array $except = null;

    /**
     * Takes what `configure()` takes.
     */
    public function __construct(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        BackedEnum|string|null $layout = null,
        ?array $only = null,
        ?array $except = null,
    ) {
        $this->options = array_filter(get_defined_vars(), fn ($value) => $value !== null);
    }

    public function getId(): string
    {
        return 'activity';
    }

    public static function for(Fortress $fortress): static
    {
        return $fortress->getPlugin(static::class);
    }

    /**
     * Whether the fortress keeps this event.
     */
    public static function keepsFor(Fortress $fortress, AccountEventType $event): bool
    {
        return $fortress->hasPlugin(static::class) && static::for($fortress)->keeps($event);
    }

    public function register(Fortress $fortress): void
    {
        $this->fortress = $fortress;

        Guardian::registerPages(Framework::Livewire, ['account-events' => AccountEvents::class]);
        Guardian::registerPages(Framework::Inertia, ['account-events' => AccountEventsController::class]);

        $fortress->feature(AccountEventsFeature::class);

        // The page is on with the plugin: `routeAction: false` keeps the activity without it.
        $this->getAccountEventsFeature()->configure();
        $this->configure(...$this->options);

        $fortress
            ->signedInPage('account-events', 'Account activity', order: 60)
            ->migration(dirname(__DIR__).'/database/migrations/2026_01_01_000006_create_account_events_table.php')
            ->prunable('account-events', AccountEventsPrunable::class);

        // A sign-in tells whether it came from a new device.
        KnownDevices::trackWhen($fortress, 'activity', fn () => $this->keeps(DeviceAccountEvent::NewDevice) || $this->keeps(AccountEvent::LoginSucceeded));
    }

    /**
     * Only what is passed changes: calling it again keeps the rest. `only` and `except` take the place of
     * those of `guardian-activity`; without either, the recommended events are kept.
     *
     * @param  array<int, AccountEventType|string>|null  $only
     * @param  array<int, AccountEventType|string>|null  $except
     */
    public function configure(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        BackedEnum|string|null $layout = null,
        ?array $only = null,
        ?array $except = null,
    ): static {
        if (array_filter([$routeAction, $routeSlug, $routeName, $layout], fn ($option) => $option !== null) !== []) {
            $this->getAccountEventsFeature()->configure($routeAction, $routeSlug, $routeName, null, null, $layout);
        }

        $this->only = $only === null ? $this->only : $this->toAccountEvents($only);
        $this->except = $except === null ? $this->except : $this->toAccountEvents($except);

        return $this;
    }

    public function keeps(AccountEventType $event): bool
    {
        $only = $this->only ?? $this->configured('only') ?? array_values(array_filter(app(EventTypes::class)->accountEvents(), fn (AccountEventType $event) => $event->isKeptByDefault()));
        $except = $this->except ?? $this->configured('except') ?? [];

        return in_array($event, $only, true) && ! in_array($event, $except, true);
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

    public function getFortress(): Fortress
    {
        return $this->fortress;
    }

    public function getAccountEventsFeature(): AccountEventsFeature
    {
        return $this->fortress->getFeature(AccountEventsFeature::class);
    }

    public function accountEventsUrl(): ?string
    {
        return $this->getAccountEventsFeature()->getUrl();
    }
}
