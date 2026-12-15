<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\Guardian\Testing\Fixtures\Actions\ChangePassword;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Datalogix\GuardianActivity\Tests\Concerns\LogsInWithAPassword;
use Datalogix\GuardianDevices\DevicesPlugin;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class, LogsInWithAPassword::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DevicesPlugin::make())->plugin(ActivityPlugin::make())]);
});

beforeEach(function () {
    Notification::fake();
});

test('an event keeps where it came from', function () {
    IpLocation::using(fn (string $ip) => 'São Paulo, BR');
    $user = $this->createUser(['password' => Hash::make('secret123')]);

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret123']);

    expect(app(ActivityLog::class)->list($user)[0]['location'])->toBe('São Paulo, BR');
});

test('an event recorded on the console has no location', function () {
    IpLocation::using(fn (string $ip) => 'São Paulo, BR');
    $user = $this->createUser();
    RequestOrigin::markAsConsole(request());

    Guardian::recordAccountEvent($user, AccountEvent::PasswordChanged);

    expect(app(ActivityLog::class)->list($user)[0]['location'])->toBeNull();
});

test('logging in is kept with how', function () {
    $this->login();

    $row = DB::table('guardian_account_events')->first();
    expect($row->type)->toBe('logged_in');
    expect(json_decode($row->details, true))->toBe(['method' => 'password', 'new_device' => true]);
});

test('a login from a browser already seen is not a new device', function () {
    $user = $this->login();
    $cookie = collect(app('cookie')->getQueuedCookies())->first(fn ($cookie) => str_ends_with($cookie->getName(), '_devices'));
    $this->app['request']->cookies->set($cookie->getName(), $cookie->getValue());
    $this->app['auth']->guard()->logout();

    app(Login::class)(['identifier' => $user->email, 'password' => 'secret123']);

    expect(json_decode(DB::table('guardian_account_events')->orderByDesc('id')->value('details'), true))->toBe(['method' => 'password', 'new_device' => false]);
    expect(app(ActivityLog::class)->list($user)[0]['description'])->not->toContain(__('new device'));
});

test('a wrong password is kept for an account that exists', function () {
    $this->login('wrong-password');

    expect($this->types())->toBe(['login_failed']);
});

test('a login nobody has keeps nothing', function () {
    try {
        app(Login::class)(['identifier' => 'nobody@example.com', 'password' => 'whatever']);
    } catch (LoginException) {
    }

    expect($this->types())->toBe([]);
});

test('a lockout is kept once', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);

    for ($i = 0; $i < Guardian::getLoginFeature()->getMaxAttempts() + 3; $i++) {
        try {
            app(Login::class)(['identifier' => $user->email, 'password' => 'wrong-password']);
        } catch (ValidationException) {
        }
    }

    expect(collect($this->types())->filter(fn ($type) => $type === 'locked_out')->count())->toBe(1);
});

test('a security event is kept even when nothing tells the user', function () {
    $user = $this->createUser(['password' => Hash::make('secret123')]);
    $this->actingAs($user);

    app(ChangePassword::class)($user, 'new-password-123');

    Notification::assertNothingSent();
    expect($this->types())->toBe(['password_changed']);
});

test('the list names the device in the language of whoever reads it', function () {
    $this->app['request']->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64; rv:130.0) Gecko/20100101 Firefox/130.0');
    $user = $this->login();

    app()->setLocale('pt_BR');
    $events = app(ActivityLog::class)->list($user);

    expect($events[0]['device'])->toBe('Firefox no Linux');
    expect($events[0]['description'])->toBe('Entrou · dispositivo novo');
    expect($events[0]['failure'])->toBeFalse();
});

test('the newest comes first and only the users own', function () {
    $user = $this->createUser();
    $other = $this->createUser();
    $fortress = Guardian::getCurrentOrDefaultFortress();

    $fortress->recordAccountEvent($user, AccountEvent::PasswordChanged);
    $fortress->recordAccountEvent($user, AccountEvent::LoggedOutEverywhere);
    $fortress->recordAccountEvent($other, AccountEvent::PasswordChanged);

    $events = app(ActivityLog::class)->list($user);

    expect(array_column($events, 'type'))->toBe(['logged_out_everywhere', 'password_changed']);
    expect($events[0]['description'])->toBe(AccountEvent::LoggedOutEverywhere->describe());
});

test('failures are marked', function () {
    $user = $this->login('wrong-password');

    expect(app(ActivityLog::class)->list($user)[0]['failure'])->toBeTrue();
});

test('the config chooses for fortresses that do not', function () {
    config(['guardian-activity.only' => ['login_failed']]);

    expect(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoginFailed))->toBeTrue();
    expect(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoggedIn))->toBeFalse();
});

test('logouts are left out by default', function () {
    expect(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoggedOut))->toBeFalse();
    expect(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoggedIn))->toBeTrue();
});

test('the page lists the events', function () {
    $user = $this->login();

    $this->actingAs($user)->get('/account/activity')->assertOk()->assertSee('logged_in');
});

test('the page is for logged in users', function () {
    $this->get('/account/activity')->assertRedirect(url('/login'));
});

test('the migration is loaded and pruning is scheduled', function () {
    $events = collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');

    expect($events)->toContain('guardian:prune');
    expect($this->migrationPaths())->toContain('create_account_events_table');
});
