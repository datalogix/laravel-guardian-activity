<?php

use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return app(ActivityLog::class)->connectionName();
    }

    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        $tableName = app(ActivityLog::class)->table();

        if ($schema->hasTable($tableName)) {
            $expected = ['fortress_id', 'authenticatable_type', 'authenticatable_id', 'type', 'ip_address', 'user_agent', 'details', 'created_at'];

            if (! $schema->hasColumns($tableName, $expected)) {
                throw new RuntimeException(
                    "A [{$tableName}] table already exists but is missing columns Guardian expects. ".
                    'Rename or drop the pre-existing table so this migration can create its own.'
                );
            }

            return;
        }

        $schema->create($tableName, function (Blueprint $table) {
            $table->id();
            $table->string('fortress_id', 20);
            // A string: the keys of the user may be UUIDs or ULIDs, not only integers.
            $table->string('authenticatable_type');
            $table->string('authenticatable_id', 64);
            $table->index(['authenticatable_type', 'authenticatable_id'], 'guardian_account_events_authenticatable_idx');
            $table->string('type', 40);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists(app(ActivityLog::class)->table());
    }
};
