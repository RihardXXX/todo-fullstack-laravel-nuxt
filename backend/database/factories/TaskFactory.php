<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'due_date' => fake()->optional(0.7)->dateTimeBetween('-5 days', '+30 days')?->format('Y-m-d'),
            'status' => fake()->randomElement(TaskStatus::cases()),
        ];
    }

    /**
     * Force a specific status.
     */
    public function status(TaskStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }
}
