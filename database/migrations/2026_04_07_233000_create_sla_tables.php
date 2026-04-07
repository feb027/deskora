<?php

use App\Domain\Shared\Enums\SlaTimelineState;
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
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('ticket_type', 64);
            $table->string('priority', 32);
            $table->unsignedInteger('first_response_minutes');
            $table->unsignedInteger('resolution_minutes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sla_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('last_resumed_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('first_response_due_at')->nullable();
            $table->timestamp('resolution_due_at');
            $table->unsignedInteger('paused_total_seconds')->default(0);
            $table->string('state', 32)->default(SlaTimelineState::ACTIVE->value);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('breached_first_response_at')->nullable();
            $table->timestamp('breached_resolution_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'state']);
        });

        DB::statement(
            "CREATE UNIQUE INDEX sla_policy_active_unique ON sla_policies(organization_id, ticket_type, priority) ".
            "WHERE is_active = true"
        );
        DB::statement(
            "CREATE UNIQUE INDEX sla_timeline_active_unique ON sla_timelines(ticket_id) ".
            "WHERE state IN ('active','paused')"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS sla_policy_active_unique');
        DB::statement('DROP INDEX IF EXISTS sla_timeline_active_unique');

        Schema::dropIfExists('sla_timelines');
        Schema::dropIfExists('sla_policies');
    }
};
