# Account activity

> Account activity for [Laravel Guardian](https://github.com/datalogix/laravel-guardian): what happens to each account, kept and listed to its user.

## Installation

```bash
composer require datalogix/laravel-guardian-activity
php artisan migrate
```

```php
use Datalogix\GuardianActivity\ActivityPlugin;

Fortress::make()->product()->default()->plugin(ActivityPlugin::make());
```

- Keeping `logged_in_from_new_device` needs the [devices plugin](https://github.com/datalogix/laravel-guardian-devices/blob/main/docs/devices.md) on the fortress. Without it, validating the fortresses throws an `ActivityConfigurationException`.

## What is kept

The plugin keeps the [account events](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#account-events) of Guardian and of the other plugins. Users see theirs on [a page](#pages), newest first, 50 at a time, from every fortress that keeps them.

By default it keeps those kept by default: logins, wrong passwords, lockouts, security events and most events of the plugins. These are kept only when asked for: `logged_out`, `login_paused`, `logged_in_from_new_device` and those a plugin marks so.

```php
use Datalogix\Guardian\Enums\AccountEvent;

ActivityPlugin::make(only: [AccountEvent::LoggedIn, AccountEvent::LoginFailed])
ActivityPlugin::make(except: [AccountEvent::LoggedIn])
ActivityPlugin::make(accountEvents: false) // kept, without the page
```

`only` and `except` take enum cases or their values. Each one a fortress doesn't pass comes from [the configuration](#configuration): a fortress passing only `only` still leaves out the `except` of the config.

## Personal data

Each event keeps its time, IP address and browser, and its location once you set up [`IpLocation`](https://github.com/datalogix/laravel-guardian/blob/main/docs/writing-plugins.md#helpers):

- `ipAddress: 'masked'` keeps only the network of the address (a /24 for IPv4, a /48 for IPv6, like `203.0.113.0`), but still the location.
- `ipAddress: false` keeps neither the address nor the location.
- `guardian:prune` deletes the events older than `prune.account_events_days` (90). `guardian:prune --days=account-events=N` overrides it once.
- The data export of a user includes its activity (`activity`), and it goes with [the user deleted](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#deleted-users).

## Reading it yourself

```php
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;

app(ActivityLog::class)->list($user);                    // the last 50
app(ActivityLog::class)->list($user, null);              // all of them
app(ActivityLog::class)->list($user, withDetails: true); // with the details of each event
app(ActivityLog::class)->list($user, since: $id);        // that event and the newer ones
app(ActivityLog::class)->page($user, before: $next);     // ['events' => [...], 'next' => ?int]
```

`ActivityPlugin::keepsFor($fortress, $event)` tells whether a fortress keeps an event.

## Options

| Option          | Default  |                                                                                                                                      |
| --------------- | -------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `accountEvents` | `true`   | The page. `false` still keeps the activity                                                                                           |
| `only`          | `null`   | The only events kept; `null` keeps those kept by default ([more](#what-is-kept))                                                     |
| `except`        | none     | Events not kept                                                                                                                      |
| `ipAddress`     | `'full'` | `'full'`, `'masked'` (`IpAddressMode`) or `false` ([more](#personal-data)); another value throws an `ActivityConfigurationException` |

The page also takes the options starting with `accountEvents`: see [the options of a page](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#the-options-of-a-page). It has no `Response` nor `MaxAttempts`.

## Pages

| Key              | Path                | Route name              | Menu                   | URL                                            |
| ---------------- | ------------------- | ----------------------- | ---------------------- | ---------------------------------------------- |
| `account-events` | `/account/activity` | `auth.account.activity` | "Account activity", 60 | `ActivityPlugin::get()->getAccountEventsUrl()` |

The page lists the activity of the user, and is listed in the [pages of a logged-in user](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#pages-of-a-logged-in-user). It links to the password update page of the [account plugin](https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md), when the fortress has it. Its Livewire component is `AccountEvents`, and its Inertia page `Guardian/AccountEvents`.

Each request loads 50 events at most. The Livewire component renders all it loaded each time, so it stops loading more at `AccountEvents::MAX_EVENTS` (500); the Inertia page adds each page to those shown in the browser.

## Configuration

| Key                         | Default                   |                                                  |
| --------------------------- | ------------------------- | ------------------------------------------------ |
| `only`                      | `null`                    | `only`, for the fortresses that don't pass it    |
| `except`                    | `[]`                      | `except`, for the fortresses that don't pass it  |
| `prune.account_events_days` | `90`                      | Days kept (`GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS`) |
| `tables.account_events`     | `guardian_account_events` | The table, on `guardian.database_connection`     |

Don't rename the table after migrating: the rollback reads this name.

## Publishing

It publishes with [the tags of Guardian](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#publishing), plus `guardian-activity-config` and `guardian-activity-lang`.
