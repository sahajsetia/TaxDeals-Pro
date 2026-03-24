<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AI agent run logs
        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('agent_type'); // lead_qualification, document_intake, organizer, tax_prep, compliance, communication, reviewer
            $table->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->json('input_data')->nullable();
            $table->json('output_data')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('tokens_used')->default(0);
            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['agent_type', 'status']);
            $table->index('case_id');
        });

        // Individual AI actions within a run
        Schema::create('agent_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->string('action'); // classify_document, score_lead, flag_risk, draft_email, etc.
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->boolean('requires_human_review')->default(false);
            $table->boolean('human_approved')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('ai_run_id');
        });

        // Structured AI outputs stored for reference
        Schema::create('ai_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->string('output_type'); // summary, risk_assessment, preparer_notes, reviewer_packet, client_message
            $table->text('content');
            $table->json('structured_data')->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['case_id', 'output_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_outputs');
        Schema::dropIfExists('agent_actions');
        Schema::dropIfExists('ai_runs');
    }
};
