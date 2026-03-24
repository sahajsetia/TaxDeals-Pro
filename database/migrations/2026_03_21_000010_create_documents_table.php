<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->foreignId('category_id')->nullable()->constrained('document_categories')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size'); // bytes
            $table->string('ai_classification')->nullable(); // AI-assigned category
            $table->decimal('ai_confidence', 5, 4)->nullable(); // 0.0000-1.0000
            $table->text('ai_extracted_data')->nullable(); // OCR / parsed data
            $table->enum('status', ['uploaded', 'pending', 'classified', 'verified', 'rejected'])->default('uploaded');
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->integer('version')->default(1);
            $table->foreignId('replaces_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['case_id', 'category_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
