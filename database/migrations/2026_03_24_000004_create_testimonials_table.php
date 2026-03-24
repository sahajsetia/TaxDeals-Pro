<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('client_title')->nullable();
            $table->string('headline')->nullable();
            $table->text('quote');
            $table->string('service_line')->nullable();
            $table->string('location_label')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->string('photo_path')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        DB::table('testimonials')->insert([
            [
                'client_name' => 'James Mitchell, CPA',
                'client_title' => 'Managing Partner, Mitchell & Associates',
                'headline' => 'Reliable outsourcing without review drag',
                'quote' => 'US Tax Deals helped us cut back-office pressure without sacrificing review quality. Their team works like an extension of our firm.',
                'service_line' => 'outsourcing',
                'location_label' => 'United States',
                'rating' => 5,
                'is_featured' => true,
                'sort_order' => 10,
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'client_name' => 'Sarah Patel',
                'client_title' => 'Senior Tax Manager, Pacific Tax Group',
                'headline' => 'Clear cross-border compliance support',
                'quote' => 'Their FBAR and FATCA handling gave us confidence on cases that required precise international compliance support.',
                'service_line' => 'compliance',
                'location_label' => 'United States',
                'rating' => 5,
                'is_featured' => true,
                'sort_order' => 20,
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'client_name' => 'Robert Kim',
                'client_title' => 'Founder, KimBooks Financial',
                'headline' => 'Consistent monthly execution',
                'quote' => 'From bookkeeping through entity and tax support, the communication is clear and the delivery is reliable.',
                'service_line' => 'bookkeeping',
                'location_label' => 'United States',
                'rating' => 5,
                'is_featured' => true,
                'sort_order' => 30,
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
