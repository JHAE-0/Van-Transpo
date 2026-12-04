<?php

namespace Database\Factories;

use App\Models\Stop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stop>
 */
class StopFactory extends Factory
{
    protected $model = Stop::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Terminal',
            'description' => fake()->sentence(),
            'latitude' => fake()->latitude(13.7, 14.0),
            'longitude' => fake()->longitude(122.1, 122.4),
        ];
    }
}
