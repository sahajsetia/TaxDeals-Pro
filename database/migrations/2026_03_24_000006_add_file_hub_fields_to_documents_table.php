<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('source_type')->nullable()->after('category_id');
            $table->string('source_label')->nullable()->after('source_type');
            $table->string('file_hash', 64)->nullable()->after('stored_path');
            $table->foreignId('duplicate_of_document_id')->nullable()->after('replaces_document_id')
                ->constrained('documents')->nullOnDelete();
            $table->json('metadata')->nullable()->after('duplicate_of_document_id');

            $table->index(['case_id', 'source_type']);
            $table->index('file_hash');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of_document_id');
            $table->dropIndex(['case_id', 'source_type']);
            $table->dropIndex(['file_hash']);
            $table->dropColumn([
                'source_type',
                'source_label',
                'file_hash',
                'metadata',
            ]);
        });
    }
};
