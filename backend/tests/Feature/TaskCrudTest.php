<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_task_owned_by_themselves(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'title' => 'Write feature tests',
            'description' => 'Cover the whole REST API.',
            'due_date' => '2026-08-01',
            'status' => TaskStatus::InProgress->value,
        ];

        $this->postJson('/api/tasks', $payload)
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'user_id', 'title', 'description', 'due_date', 'status']])
            ->assertJsonPath('data.title', 'Write feature tests')
            ->assertJsonPath('data.description', 'Cover the whole REST API.')
            ->assertJsonPath('data.due_date', '2026-08-01')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Write feature tests',
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_created_task_defaults_to_pending_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', ['title' => 'Task without status'])
            ->assertCreated();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Task without status',
            'user_id' => $user->id,
            'status' => TaskStatus::Pending->value,
        ]);
    }

    public function test_ownership_cannot_be_spoofed_through_the_payload(): void
    {
        $user = User::factory()->create();
        $victim = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', [
            'title' => 'Injected owner attempt',
            'user_id' => $victim->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Injected owner attempt',
            'user_id' => $user->id,
        ]);
    }

    public function test_creating_a_task_requires_a_title(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', ['description' => 'no title here'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_creating_a_task_rejects_a_too_short_title(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', ['title' => 'ab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_creating_a_task_rejects_an_invalid_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', ['title' => 'Valid title', 'status' => 'archived'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_guest_cannot_create_a_task(): void
    {
        $this->postJson('/api/tasks', ['title' => 'No auth here'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_user_can_view_their_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.user_id', $user->id);
    }

    public function test_user_can_update_their_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->status(TaskStatus::Pending)->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Updated title',
            'status' => TaskStatus::Completed->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated title')
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated title',
            'status' => 'completed',
        ]);
    }

    public function test_user_can_partially_update_their_own_task_with_patch(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->status(TaskStatus::Pending)->create([
            'title' => 'Keep this title',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/tasks/{$task->id}", [
            'status' => TaskStatus::InProgress->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Keep this title')
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_updating_a_task_validates_the_title(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", ['title' => 'ab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_user_can_delete_their_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_viewing_a_missing_task_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_updating_a_missing_task_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/tasks/999999', ['title' => 'Whatever title'])
            ->assertNotFound();
    }

    public function test_deleting_a_missing_task_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/999999')
            ->assertNotFound();
    }
}
