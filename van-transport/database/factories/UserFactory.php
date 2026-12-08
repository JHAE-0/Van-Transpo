<?php

namespace Database\Factories;

use App\Models\Role;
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
            'role_id' => Role::idFor(Role::STUDENT),
            'first_name' => fake()->firstName(),
            'middle_initial' => null,
            'last_name' => fake()->lastName(),
            'email' => null,
            'phone' => fake()->unique()->numerify('09#########'),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is a terminal operator linked to a terminal.
     */
    public function operator(Stop|int|null $terminal = null): static
    {
        $stopId = $terminal instanceof Stop ? $terminal->id : $terminal;

        return $this->state(fn (array $attributes) => [
            'role_id' => Role::idFor(Role::OPERATOR),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('09#########'),
            'is_active' => true,
        ])->afterCreating(function (User $user) use ($stopId) {
            $resolvedStopId = $stopId ?? Stop::factory()->create()->id;
            $user->assignTerminal($resolvedStopId);
        });
    }

    /**
     * Indicate that the user is the system owner.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => Role::idFor(Role::SUPER_ADMIN),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'is_active' => true,
        ]);
    }
}
