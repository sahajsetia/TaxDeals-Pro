<?php

namespace Database\Factories;

use App\Models\Request;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestFactory extends Factory
{
    protected $model = Request::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name,
            'email' => $this->faker->email,
            'phone' => $this->faker->phoneNumber,   
            'status' => $this->faker->randomElement(['pending', 'in_progress', 'on_hold', 'completed', 'cancelled']),
            'comments' => $this->faker->paragraph,
            'files' => [$this->faker->word . '.pdf'],
            'additional_files' => [$this->faker->word . '.pdf'],
            'user_id' => User::inRandomOrder()->first()?->id ?? User::factory(),
        ];
    }
} 