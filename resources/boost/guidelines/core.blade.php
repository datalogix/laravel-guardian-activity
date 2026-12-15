## Laravel Guardian Activity

`datalogix/laravel-guardian-activity` keeps the account events of Guardian and its plugins in the `guardian_account_events` table and lists them to each user at `/account/activity`.

- Add it per fortress with `->plugin(ActivityPlugin::make(...))` and run `php artisan migrate`. Add `DevicesPlugin::make()` (`laravel-guardian-devices`) to the same fortress for logins to tell a new device: keeping `logged_in_from_new_device` without it throws when the fortresses are validated.
- `only` and `except` choose the events (`AccountEvent` cases, those of the plugins, or their values), per fortress or in `guardian-activity.only`/`except`; `accountEvents: false` keeps them without the page.
- `ipAddress: 'masked'` keeps only the network, `false` none. Locations need `IpLocation::useCloudflare()` or `IpLocation::using()` of Guardian.
- `guardian:prune` deletes events after 90 days (`GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS`).
- Read them with `app(ActivityLog::class)->list($user)` (`Datalogix\GuardianActivity\Support\Auth\ActivityLog`); the page URL is `ActivityPlugin::get()->getAccountEventsUrl()`.

@verbatim
```php
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianDevices\DevicesPlugin;

Fortress::make()->product()->default()->plugins([DevicesPlugin::make(), ActivityPlugin::make(ipAddress: 'masked')]);
```
@endverbatim
