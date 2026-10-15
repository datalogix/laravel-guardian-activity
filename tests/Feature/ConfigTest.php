<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\ActivityServiceProvider;
use Datalogix\GuardianActivity\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class ConfigTest extends TestCase
{
    protected function migration(): string
    {
        return $this->packageMigrationPaths()[0];
    }

    public function test_the_table_can_be_renamed(): void
    {
        // An application has one set of tables, and index names are database-wide.
        Schema::drop('account_events');

        config(['guardian-activity.table' => 'guardian_account_events']);

        (require $this->migration())->up();

        $this->assertTrue(Schema::hasTable('guardian_account_events'));

        Fortress::make()->basic()->plugin(ActivityPlugin::make())->recordAccountEvent($this->createUser(), AccountEvent::LoginSucceeded);

        $this->assertDatabaseHas('guardian_account_events', ['type' => AccountEvent::LoginSucceeded->value]);

        (require $this->migration())->down();

        $this->assertFalse(Schema::hasTable('guardian_account_events'));
    }

    public function test_the_table_can_live_on_another_connection(): void
    {
        config([
            'database.connections.guardian' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'guardian.database_connection' => 'guardian',
        ]);

        (require $this->migration())->up();

        $this->assertTrue(Schema::connection('guardian')->hasTable('account_events'));

        Fortress::make()->basic()->plugin(ActivityPlugin::make())->recordAccountEvent($this->createUser(), AccountEvent::LoginSucceeded);

        $this->assertSame(1, DB::connection('guardian')->table('account_events')->where('type', AccountEvent::LoginSucceeded->value)->count());
        $this->assertDatabaseCount('account_events', 0);

        (require $this->migration())->down();

        $this->assertFalse(Schema::connection('guardian')->hasTable('account_events'));
        $this->assertTrue(Schema::hasTable('account_events'));
    }

    public function test_the_migration_is_published_with_those_of_guardian(): void
    {
        $paths = ServiceProvider::pathsToPublish(ActivityServiceProvider::class, 'guardian-migrations');

        $this->assertSame([realpath(dirname(__DIR__, 2).'/database/migrations')], array_map('realpath', array_keys($paths)));
        $this->assertSame([database_path('migrations')], array_values($paths));
    }
}
