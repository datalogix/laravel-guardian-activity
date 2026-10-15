# Laravel Guardian Activity

> Account activity for [Laravel Guardian](https://github.com/datalogix/laravel-guardian): what happens to each account, kept and listed to its user.

## Installation

```bash
composer require datalogix/laravel-guardian-activity
```

Add the plugin to each fortress that keeps its activity, and run the migrations:

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;

Guardian::registerFortress(Fortress::make()->basic()->default()->plugin(ActivityPlugin::make()));
```

```bash
php artisan migrate
```

Its options are the named arguments of `make()`. `ActivityPlugin::get()` is the plugin of the current fortress, and `ActivityPlugin::for($fortress)` the one of a given fortress. `configure()` changes its options later, with the same arguments: only those passed change.

## Account activity

The plugin keeps the account events of Guardian and of the other plugins (`AccountEventRecorded`) in the `account_events` table, and lists them to each user at `/account/activity` (`ActivityPlugin::get()->accountEventsUrl()`): the events of the user in every fortress that keeps them, newest first, with failures in red. The page is listed among the pages of a signed-in user. Nothing is kept, and the table isn't created, until a fortress has the plugin.

By default it keeps the recommended events: sign-ins (how, and whether from a new device), wrong passwords of accounts that exist, lockouts, the security events (account events that change the security of an account, like a changed password), whether or not a plugin tells the user of them, and the events of the plugins. Sign-outs, a separate new device event, the pause after the failed attempts on an account (`login_failures`, already kept as a lockout) and those a plugin marks so are kept only when asked for. Choose per fortress with `AccountEvent` cases, those of the plugins, or their values, or for every fortress in `guardian-activity.only` and `guardian-activity.except`:

```php
use Datalogix\Guardian\Enums\AccountEvent;

ActivityPlugin::make(only: [AccountEvent::LoginSucceeded, AccountEvent::LoginFailed])
ActivityPlugin::make(except: [AccountEvent::LoginSucceeded])
ActivityPlugin::make(routeAction: false) // kept, without the page
```

Each event keeps its time, IP address and browser (the first 500 characters of its user agent): personal data, deleted after 90 days by `guardian:prune` (`guardian-activity.prune_days`, `GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS`). Keeping sign-ins also keeps, in a cookie of each browser, the browsers each user signed in from, to tell a new device.

The data export of a user gets its activity (`activity`), and deleting a user deletes it. To read it yourself:

```php
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;

app(ActivityLog::class)->list($user);                    // the last 50, as the page shows them
app(ActivityLog::class)->list($user, withDetails: true); // with what each was kept with
```

## Page

| Key | Livewire component | Inertia page |
| --- | --- | --- |
| `account-events` | `AccountEvents` | `Guardian/AccountEvents` |

Its route and layout are `routeAction`, `routeSlug`, `routeName` and `layout`.

The plugin publishes with the tags of Guardian, so publishing those of Guardian brings its files too: `guardian-views` (Livewire views), `guardian-inertia-vue` and `guardian-inertia-react` (Inertia pages) and `guardian-migrations`. Its config and translations have tags of their own:

```bash
php artisan vendor:publish --tag=guardian-activity-config
php artisan vendor:publish --tag=guardian-activity-lang
```

The table is `guardian-activity.table`, on the connection of Guardian's tables (`guardian.database_connection`). Don't rename it after migrating: the rollback reads this name. The translations go to `lang/vendor/guardian-activity`. It ships a Brazilian Portuguese one.

## Testing

```bash
composer test
```

During development, the core is installed from `../laravel-guardian` through a path repository.
