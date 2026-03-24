<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_packets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('prepared_by')->constrained('users');
            $table->foreignId('assigned_reviewer')->nullable()->constrained('users')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->json('key_changes')->nullable(); // year-over-year changes
            $table->json('unusual_items')->nullable();
            $table->json('missing_forms')->nullable();
            $table->decimal('overall_confidence', 5, 4)->nullable();
            $table->enum('status', ['draft', 'submitted', 'in_review', 'approved', 'rejected', 'revision_needed'])->default('draft');
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['case_id', 'status']);
        });

        Schema::create('review_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_packet_id')->constrained('review_packets')->cascadeOnDelete();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->enum('severity', ['info', 'warning', 'critical']);
            $table->string('category'); // compliance, accuracy, missing_data, risk, deadline
            $table->string('title');
            $table->text('description');
            $table->boolean('is_resolved')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['review_packet_id', 'severity']);
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('review_packet_id')->nullable()->constrained('review_packets')->nullOnDelete();
            $table->string('approval_type'); // reviewer_signoff, client_consent, engagement_letter, filing_authorization
            $table->foreignId('approved_by')->constrained('users');
            $table->enum('decision', ['approved', 'rejected', 'conditional']);
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->index('case_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('review_flags');
        Schema::dropIfExists('review_packets');
    }
};
