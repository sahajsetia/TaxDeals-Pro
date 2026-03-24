<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_report_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('window_key', 20);
            $table->string('window_label', 50);
            $table->foreignId('captured_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('captured_at');
            $table->timestamp('generated_from')->nullable();
            $table->timestamp('generated_to')->nullable();
            $table->timestamp('latest_event_at')->nullable();
            $table->json('report_payload');
            $table->timestamps();

            $table->index(['window_key', 'captured_at']);
            $table->index('captured_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_report_snapshots');
    }
};
