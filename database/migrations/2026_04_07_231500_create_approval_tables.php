<?php

use App\Domain\Shared\Enums\ApprovalState;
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
        Schema::create('approval_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('ticket_type', 64);
            $table->string('priority', 32);
            $table->boolean('requires_approval')->default(true);
            $table->foreignId('l1_approver_user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('l2_approver_user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->foreignId('approver_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('state', 32)->default(ApprovalState::PENDING_L1->value);
            $table->timestamp('due_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['organization_id', 'state']);
        });

        Schema::create('approval_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')
                ->constrained('approval_requests')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('decision', 32);
            $table->foreignId('decider_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();
        });

        DB::statement(
            "CREATE UNIQUE INDEX approval_request_active_unique ON approval_requests(ticket_id) ".
            "WHERE state IN ('pending_l1','pending_l2')"
        );
        DB::statement(
            "CREATE UNIQUE INDEX approval_policy_active_unique ON approval_policies(organization_id, ticket_type, priority) ".
            "WHERE is_active = true"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS approval_request_active_unique');
        DB::statement('DROP INDEX IF EXISTS approval_policy_active_unique');

        Schema::dropIfExists('approval_decisions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_policies');
    }
};
