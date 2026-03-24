<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('channel', ['email', 'sms', 'portal']);
            $table->string('subject')->nullable();
            $table->text('body');
            $table->json('variables')->nullable(); // e.g. ["client_name", "case_number", "missing_items"]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users'); // recipient
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete(); // staff or null for AI
            $table->foreignId('template_id')->nullable()->constrained('communication_templates')->nullOnDelete();
            $table->enum('channel', ['email', 'sms', 'portal']);
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->enum('status', ['draft', 'queued', 'sent', 'delivered', 'failed', 'read'])->default('draft');
            $table->boolean('ai_generated')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['case_id', 'channel']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communications');
        Schema::dropIfExists('communication_templates');
    }
};
