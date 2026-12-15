<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\ActivityServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

function accountEventsMigrationPath(): string
{
    return test()->packageMigrationPaths()[0];
}

test('the table can be renamed', function () {
    // An application has one set of tables, and index names are database-wide.
    Schema::drop('guardian_account_events');

    config(['guardian-activity.tables.account_events' => 'account_activity']);

    (require accountEventsMigrationPath())->up();

    expect(Schema::hasTable('account_activity'))->toBeTrue();

    Fortress::make()->basic()->plugin(ActivityPlugin::make())->recordAccountEvent($this->createUser(), AccountEvent::LoggedIn);

    $this->assertDatabaseHas('account_activity', ['type' => AccountEvent::LoggedIn->value]);

    (require accountEventsMigrationPath())->down();

    expect(Schema::hasTable('account_activity'))->toBeFalse();
});

test('the table can live on another connection', function () {
    config([
        'database.connections.guardian' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'guardian.database_connection' => 'guardian',
    ]);

    (require accountEventsMigrationPath())->up();

    expect(Schema::connection('guardian')->hasTable('guardian_account_events'))->toBeTrue();

    Fortress::make()->basic()->plugin(ActivityPlugin::make())->recordAccountEvent($this->createUser(), AccountEvent::LoggedIn);

    expect(DB::connection('guardian')->table('guardian_account_events')->where('type', AccountEvent::LoggedIn->value)->count())->toBe(1);
    $this->assertDatabaseCount('guardian_account_events', 0);

    (require accountEventsMigrationPath())->down();

    expect(Schema::connection('guardian')->hasTable('guardian_account_events'))->toBeFalse();
    expect(Schema::hasTable('guardian_account_events'))->toBeTrue();
});

test('the migration is published with those of guardian', function () {
    $paths = ServiceProvider::pathsToPublish(ActivityServiceProvider::class, 'guardian-migrations');

    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(dirname(__DIR__, 2).'/database/migrations')]);
    expect(array_values($paths))->toBe([database_path('migrations')]);
});
