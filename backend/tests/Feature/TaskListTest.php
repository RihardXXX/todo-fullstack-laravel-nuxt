<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_tasks(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_regular_user_sees_only_their_own_tasks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Task::factory()->for($user)->count(3)->create();
        Task::factory()->for($other)->count(2)->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $row) {
            $this->assertSame($user->id, $row['user_id']);
        }
    }

    public function test_admin_sees_every_task(): void
    {
        $admin = User::factory()->admin()->create();

        Task::factory()->count(3)->create();
        Task::factory()->for($admin)->count(2)->create();

        Sanctum::actingAs($admin);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('meta.total', 5)
            ->assertJsonCount(5, 'data');
    }

    public function test_tasks_are_paginated_with_expected_meta(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->count(15)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonStructure([
                'data' => [
                    ['id', 'user_id', 'title', 'description', 'due_date', 'status', 'created_at', 'updated_at'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
            ])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.from', 1)
            ->assertJsonPath('meta.to', 10);

        $this->getJson('/api/tasks?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_per_page_controls_page_size(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->count(12)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->status(TaskStatus::Pending)->count(2)->create();
        Task::factory()->for($user)->status(TaskStatus::Completed)->count(3)->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks?status=completed')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $row) {
            $this->assertSame('completed', $row['status']);
        }
    }

    public function test_tasks_can_be_searched_by_title_and_description(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create([
            'title' => 'Buy groceries',
            'description' => 'milk, eggs and bread',
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Walk the dog',
            'description' => 'around the block',
        ]);

        Sanctum::actingAs($user);

        // Matches on the title.
        $this->getJson('/api/tasks?search=groceries')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Buy groceries');

        // Matches on the description.
        $this->getJson('/api/tasks?search=eggs')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Buy groceries');
    }

    public function test_search_only_returns_own_tasks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Task::factory()->for($user)->create(['title' => 'Shared keyword mine']);
        Task::factory()->for($other)->create(['title' => 'Shared keyword theirs']);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?search=Shared keyword')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Shared keyword mine');
    }

    public function test_tasks_can_be_sorted_by_title(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['title' => 'Charlie']);
        Task::factory()->for($user)->create(['title' => 'Alpha']);
        Task::factory()->for($user)->create(['title' => 'Bravo']);

        Sanctum::actingAs($user);

        $asc = $this->getJson('/api/tasks?sort=title&direction=asc')->assertOk();
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], array_column($asc->json('data'), 'title'));

        $desc = $this->getJson('/api/tasks?sort=title&direction=desc')->assertOk();
        $this->assertSame(['Charlie', 'Bravo', 'Alpha'], array_column($desc->json('data'), 'title'));
    }

    public function test_list_rejects_invalid_query_parameters(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?per_page=0')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/tasks?per_page=101')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/tasks?status=not-a-status')->assertStatus(422)->assertJsonValidationErrors('status');
        $this->getJson('/api/tasks?sort=user_id')->assertStatus(422)->assertJsonValidationErrors('sort');
        $this->getJson('/api/tasks?direction=upwards')->assertStatus(422)->assertJsonValidationErrors('direction');
    }
}
