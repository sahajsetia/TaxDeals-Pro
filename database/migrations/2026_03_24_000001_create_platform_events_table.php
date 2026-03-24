<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 120);
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('service_line', 80)->nullable();
            $table->string('module', 80)->nullable();
            $table->timestamp('event_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'event_at']);
            $table->index(['entity_type', 'entity_id']);
            $table->index(['actor_type', 'actor_id']);
            $table->index(['service_line', 'event_at']);
            $table->index(['module', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_events');
    }
};
