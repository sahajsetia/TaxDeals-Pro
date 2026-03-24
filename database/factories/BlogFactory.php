<?php

namespace Database\Factories;

use App\Models\Blog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BlogFactory extends Factory
{
    protected $model = Blog::class;

    public function definition()
    {
        $title = $this->faker->sentence(rand(4,8));
        return [
            'user_id' => null,
            'title' => $title,
            'subtitle' => $this->faker->sentence(6),
            'slug' => Str::slug($title) . '-' . Str::random(6),
            'content' => '<p>' . implode('</p><p>', $this->faker->paragraphs(5)) . '</p>',
            'cover_image' => null,
            'is_featured' => false,
            'published_at' => now()->subDays(rand(0, 365)),
        ];
    }
}
