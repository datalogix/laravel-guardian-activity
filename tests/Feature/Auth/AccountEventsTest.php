<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Actions\UpdatePassword;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class AccountEventsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()->plugin(ActivityPlugin::make())];
    }

    protected function keepingOnlyFailedSignIns(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::LoginFailed]))];
    }

    protected function keepingAllButSignIns(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(except: ['login_succeeded']))];
    }

    protected function keepingLogouts(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(only: [AccountEvent::Logout]))];
    }

    protected function withoutThePage(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make(routeAction: false))];
    }

    protected function withoutTheFeature(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function events(): ActivityLog
    {
        return app(ActivityLog::class);
    }

    protected function types(): array
    {
        return DB::table('account_events')->orderBy('id')->pluck('type')->all();
    }

    protected function signIn(string $password = 'secret123')
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);

        try {
            app(Login::class)(['login' => $user->email, 'password' => $password]);
        } catch (ValidationException) {
            // A wrong password is what some tests are about.
        }

        return $user;
    }

    public function test_signing_in_is_kept_with_how(): void
    {
        $this->signIn();

        $row = DB::table('account_events')->first();
        $this->assertSame('login_succeeded', $row->type);
        $this->assertSame(['method' => 'password', 'new_device' => true], json_decode($row->details, true));
    }

    public function test_a_sign_in_from_a_browser_already_seen_is_not_a_new_device(): void
    {
        $user = $this->signIn();
        $cookie = collect(app('cookie')->getQueuedCookies())->first(fn ($cookie) => str_ends_with($cookie->getName(), '_devices'));
        $this->app['request']->cookies->set($cookie->getName(), $cookie->getValue());
        $this->app['auth']->guard()->logout();

        app(Login::class)(['login' => $user->email, 'password' => 'secret123']);

        $this->assertSame(['method' => 'password'], json_decode(DB::table('account_events')->orderByDesc('id')->value('details'), true));
        $this->assertStringNotContainsString(__('new device'), $this->events()->list($user)[0]['description']);
    }

    public function test_a_wrong_password_is_kept_for_an_account_that_exists(): void
    {
        $this->signIn('wrong-password');

        $this->assertSame(['login_failed'], $this->types());
    }

    public function test_a_login_nobody_has_keeps_nothing(): void
    {
        try {
            app(Login::class)(['login' => 'nobody@example.com', 'password' => 'whatever']);
        } catch (LoginException) {
        }

        $this->assertSame([], $this->types());
    }

    public function test_a_lockout_is_kept_once(): void
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);

        for ($i = 0; $i < Guardian::getLoginFeature()->getMaxAttempts() + 3; $i++) {
            try {
                app(Login::class)(['login' => $user->email, 'password' => 'wrong-password']);
            } catch (ValidationException) {
            }
        }

        $this->assertSame(1, collect($this->types())->filter(fn ($type) => $type === 'locked_out')->count());
    }

    public function test_a_security_event_is_kept_even_when_nothing_tells_the_user(): void
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);
        $this->actingAs($user);

        app(UpdatePassword::class)([
            'current_password' => 'secret123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        Notification::assertNothingSent();
        $this->assertSame(['password_changed'], $this->types());
    }

    public function test_the_list_names_the_device_in_the_language_of_whoever_reads_it(): void
    {
        $this->app['request']->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64; rv:130.0) Gecko/20100101 Firefox/130.0');
        $user = $this->signIn();

        app()->setLocale('pt_BR');
        $events = $this->events()->list($user);

        $this->assertSame('Firefox no Linux', $events[0]['device']);
        $this->assertSame('Entrou · dispositivo novo', $events[0]['description']);
        $this->assertFalse($events[0]['failure']);
    }

    public function test_the_newest_comes_first_and_only_the_users_own(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $fortress = Guardian::getCurrentOrDefaultFortress();

        $fortress->recordAccountEvent($user, AccountEvent::PasswordChanged);
        $fortress->recordAccountEvent($user, AccountEvent::SignedOutEverywhere);
        $fortress->recordAccountEvent($other, AccountEvent::PasswordChanged);

        $events = $this->events()->list($user);

        $this->assertSame(['signed_out_everywhere', 'password_changed'], array_column($events, 'type'));
        $this->assertSame(AccountEvent::SignedOutEverywhere->label(), $events[0]['description']);
    }

    public function test_failures_are_marked(): void
    {
        $user = $this->signIn('wrong-password');

        $this->assertTrue($this->events()->list($user)[0]['failure']);
    }

    #[WithFortresses('keepingOnlyFailedSignIns')]
    public function test_a_fortress_keeps_only_what_it_asks_for(): void
    {
        $this->signIn('wrong-password');
        $this->signIn();

        $this->assertSame(['login_failed'], $this->types());
    }

    #[WithFortresses('keepingAllButSignIns')]
    public function test_a_fortress_leaves_out_what_it_asks_to(): void
    {
        $this->signIn('wrong-password');
        $this->signIn();

        $this->assertSame(['login_failed'], $this->types());
    }

    public function test_the_config_chooses_for_fortresses_that_do_not(): void
    {
        config(['guardian-activity.only' => ['login_failed']]);

        $this->assertTrue(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoginFailed));
        $this->assertFalse(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoginSucceeded));
    }

    public function test_logouts_are_left_out_by_default(): void
    {
        $this->assertFalse(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::Logout));
        $this->assertTrue(ActivityPlugin::keepsFor(Guardian::getCurrentOrDefaultFortress(), AccountEvent::LoginSucceeded));
    }

    #[WithFortresses('keepingLogouts')]
    public function test_logouts_are_kept_when_asked_for(): void
    {
        $this->actingAs($this->createUser());

        app(Logout::class)();

        $this->assertSame(['logout'], $this->types());
    }

    #[WithFortresses('withoutThePage')]
    public function test_events_are_kept_without_the_page(): void
    {
        $this->signIn();

        $this->assertSame(['login_succeeded'], $this->types());
        $this->assertNull(ActivityPlugin::get()->accountEventsUrl());
    }

    #[WithFortresses('withoutTheFeature')]
    public function test_nothing_is_kept_without_the_feature(): void
    {
        $this->signIn();

        $this->assertSame([], $this->types());
        $this->assertStringNotContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }

    public function test_the_page_lists_the_events(): void
    {
        $user = $this->signIn();

        $this->actingAs($user)->get('/account/activity')->assertOk()->assertSee('login_succeeded');
    }

    public function test_the_page_is_for_signed_in_users(): void
    {
        $this->get('/account/activity')->assertRedirect(url('/login'));
    }

    public function test_pruning_deletes_what_is_older_than_the_days_to_keep(): void
    {
        $this->signIn('wrong-password');
        $this->travel(91)->days();
        $this->signIn();

        $this->artisan('guardian:prune')->assertSuccessful();

        $this->assertSame(['login_succeeded'], $this->types());
    }

    public function test_the_migration_is_loaded_and_pruning_is_scheduled(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');

        $this->assertStringContainsString('guardian:prune', $events);
        $this->assertStringContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }
}
