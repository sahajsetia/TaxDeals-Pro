<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('case_number')->unique(); // e.g. UTD-2026-001234
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('service_type_id')->constrained('service_types');
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->integer('tax_year')->nullable();
            $table->enum('status', [
                'intake', 'documents_pending', 'organizing',
                'in_preparation', 'quality_check', 'in_review',
                'client_review', 'revisions', 'approved',
                'filing', 'filed', 'completed',
                'on_hold', 'cancelled'
            ])->default('intake');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->foreignId('assigned_preparer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->text('ai_summary')->nullable();
            $table->json('risk_flags')->nullable();
            $table->decimal('engagement_fee', 10, 2)->nullable();
            $table->boolean('engagement_signed')->default(false);
            $table->timestamp('engagement_signed_at')->nullable();
            $table->date('filing_deadline')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'priority']);
            $table->index('case_number');
            $table->index('tax_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cases');
    }
};
