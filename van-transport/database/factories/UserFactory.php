<?php

namespace Database\Factories;

use App\Models\Stop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => null,
            'phone' => fake()->unique()->numerify('09#########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'student',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is a terminal operator linked to a terminal.
     */
    public function operator(): static
    {
        return $this->state(function (array $attributes) {
            $terminal = Stop::factory()->create();

            return [
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->unique()->numerify('09#########'),
                'role' => 'operator',
                'terminal_id' => $terminal->id,
                'is_active' => true,
            ];
        });
    }

    /**
     * Indicate that the user is the system owner.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'role' => 'super_admin',
            'terminal_id' => null,
            'is_active' => true,
        ]);
    }
}
