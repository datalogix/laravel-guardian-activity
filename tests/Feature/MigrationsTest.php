<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Illuminate\Support\Facades\Schema;

function accountEventsMigration(): object
{
    return require test()->packageMigrationPaths()[0];
}

test('rolling back drops the table and nothing else', function () {
    expect(Schema::hasTable('guardian_account_events'))->toBeTrue();

    accountEventsMigration()->down();

    expect(Schema::hasTable('guardian_account_events'))->toBeFalse();
    expect(Schema::hasTable('users'))->toBeTrue();
});

it('runs again after a rollback', function () {
    accountEventsMigration()->down();
    accountEventsMigration()->up();

    expect(Schema::hasTable('guardian_account_events'))->toBeTrue();
});

test('running it twice changes nothing', function () {
    accountEventsMigration()->up();

    expect(Schema::hasTable('guardian_account_events'))->toBeTrue();
});

test('a table of the application with the same name is not taken over', function () {
    Schema::drop('guardian_account_events');
    Schema::create('guardian_account_events', fn ($table) => $table->id());

    expect(fn () => accountEventsMigration()->up())
        ->toThrow(TableConfigurationException::class, '[guardian_account_events] table already exists but is missing the columns [fortress_id]');
});

test('the user keys are kept as strings for uuids and ulids', function () {
    expect(['varchar', 'string', 'text'])->toContain(Schema::getColumnType('guardian_account_events', 'authenticatable_id'));
});
