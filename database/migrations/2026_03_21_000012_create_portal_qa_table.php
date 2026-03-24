<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('asked_by')->constrained('users'); // staff user
            $table->text('question');
            $table->enum('priority', ['low', 'normal', 'high'])->default('normal');
            $table->boolean('is_answered')->default(false);
            $table->timestamps();

            $table->index(['case_id', 'is_answered']);
        });

        Schema::create('portal_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portal_question_id')->constrained('portal_questions')->cascadeOnDelete();
            $table->foreignId('answered_by')->constrained('users'); // client user
            $table->text('answer');
            $table->json('attachments')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_answers');
        Schema::dropIfExists('portal_questions');
    }
};
