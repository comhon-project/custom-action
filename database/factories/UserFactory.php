<?php

namespace Database\Factories;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<User>
     */
    protected $model = User::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => str_replace("'", '', fake()->lastName()),
            'first_name' => str_replace("'", '', fake()->firstName()),
            'email' => $this->faker->unique()->safeEmail,
            'status' => 'foo',
            'translation' => 'foo',
            'preferred_locale' => 'en',
            'preferred_timezone' => 'UTC',
            'last_login_at' => Carbon::parse('2022-12-12T00:00:00Z'),
            'verified_at' => '2022-11-11',
        ];
    }

    public function preferredTimezone(?string $timezone): static
    {
        return $this->state(function (array $attributes) use ($timezone) {
            return [
                'preferred_timezone' => $timezone,
            ];
        });
    }

    public function hasConsumerAbility(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'has_consumer_ability' => true,
            ];
        });
    }
}
