<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_saved_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('surface_key', 80);
            $table->string('route_name', 160);
            $table->string('name', 160);
            $table->json('query_params')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'surface_key']);
            $table->index(['user_id', 'is_pinned']);
        });

        Schema::create('staff_navigation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item_key', 190);
            $table->string('item_type', 80);
            $table->string('title', 190);
            $table->string('subtitle', 255)->nullable();
            $table->string('href', 255);
            $table->json('meta')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('favorited_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'item_key']);
            $table->index(['user_id', 'is_favorite']);
            $table->index(['user_id', 'last_accessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_navigation_items');
        Schema::dropIfExists('staff_saved_views');
    }
};
