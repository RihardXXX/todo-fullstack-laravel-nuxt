<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a starter admin, a regular user
     * and a spread of demo tasks across every status.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
        ]);

        foreach ([$admin, $user] as $owner) {
            Task::factory()->status(TaskStatus::Pending)->count(4)->for($owner)->create();
            Task::factory()->status(TaskStatus::InProgress)->count(3)->for($owner)->create();
            Task::factory()->status(TaskStatus::Completed)->count(3)->for($owner)->create();
        }

        // A couple of deterministic tasks so the list is recognisable after a fresh seed.
        Task::factory()->for($user)->create([
            'title' => 'Прочитать ТЗ и выбрать стек',
            'description' => 'Laravel API + Nuxt SPA, Sanctum Bearer token.',
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => TaskStatus::Completed,
        ]);

        Task::factory()->for($user)->create([
            'title' => 'Сверстать список задач',
            'description' => 'Сортировка, фильтр по статусу, поиск с debounce и пагинация.',
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => TaskStatus::InProgress,
        ]);
    }
}
