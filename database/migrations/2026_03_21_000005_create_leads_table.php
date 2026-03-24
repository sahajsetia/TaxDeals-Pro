<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $table->foreignId('lead_source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->string('source_page')->nullable(); // URL where lead entered
            $table->enum('status', [
                'new', 'contacted', 'qualified', 'unqualified',
                'booked', 'converted', 'lost'
            ])->default('new');
            $table->integer('score')->default(0); // AI-generated lead score 0-100
            $table->enum('urgency', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->json('intake_answers')->nullable(); // structured AI intake responses
            $table->text('ai_notes')->nullable(); // AI qualification summary
            $table->string('recommended_action')->nullable(); // consult, portal_invite, cpa_route
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_to_client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'score']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
