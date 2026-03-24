<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            // Referrer details
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            // Referred person details
            $table->string('ref_name');
            $table->string('ref_email');
            $table->string('ref_phone')->nullable();
            // Optional note
            $table->text('comments')->nullable();
            // Optional association with a user (creator/owner)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};


