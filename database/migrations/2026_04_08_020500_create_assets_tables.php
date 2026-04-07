<?php

use App\Domain\Shared\Enums\AssetStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('asset_tag', 64);
            $table->string('name');
            $table->string('category', 64);
            $table->string('status', 32)->default(AssetStatus::IN_STOCK->value);
            $table->string('serial_number')->nullable();
            $table->date('purchase_date')->nullable();
            $table->date('warranty_until')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'asset_tag']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')
                ->constrained('assets')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('assigned_to_user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('assigned_to_ticket_id')
                ->nullable()
                ->constrained('tickets')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'assigned_at']);
        });

        if ($driver === 'pgsql') {
            DB::statement(
                'ALTER TABLE asset_assignments ADD CONSTRAINT asset_assignment_target_xor ' .
                'CHECK ((assigned_to_user_id IS NULL) <> (assigned_to_ticket_id IS NULL))'
            );
        }

        if ($driver === 'sqlite') {
            DB::statement(
                "CREATE TRIGGER asset_assignment_target_xor_insert
                BEFORE INSERT ON asset_assignments
                FOR EACH ROW
                WHEN (
                    (NEW.assigned_to_user_id IS NULL AND NEW.assigned_to_ticket_id IS NULL) OR
                    (NEW.assigned_to_user_id IS NOT NULL AND NEW.assigned_to_ticket_id IS NOT NULL)
                )
                BEGIN
                    SELECT RAISE(ABORT, 'asset_assignment_target_xor');
                END"
            );

            DB::statement(
                "CREATE TRIGGER asset_assignment_target_xor_update
                BEFORE UPDATE ON asset_assignments
                FOR EACH ROW
                WHEN (
                    (NEW.assigned_to_user_id IS NULL AND NEW.assigned_to_ticket_id IS NULL) OR
                    (NEW.assigned_to_user_id IS NOT NULL AND NEW.assigned_to_ticket_id IS NOT NULL)
                )
                BEGIN
                    SELECT RAISE(ABORT, 'asset_assignment_target_xor');
                END"
            );
        }

        DB::statement(
            'CREATE UNIQUE INDEX asset_assignment_active_unique ON asset_assignments(asset_id) ' .
            'WHERE released_at IS NULL'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS asset_assignment_target_xor_insert');
            DB::statement('DROP TRIGGER IF EXISTS asset_assignment_target_xor_update');
        }

        DB::statement('DROP INDEX IF EXISTS asset_assignment_active_unique');

        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
    }
};
