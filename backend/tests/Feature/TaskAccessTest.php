<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_another_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->for($owner)->create();

        Sanctum::actingAs($intruder);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->for($owner)->create(['title' => 'Original title']);

        Sanctum::actingAs($intruder);

        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Hijacked title'])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original title',
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->for($owner)->create();

        Sanctum::actingAs($intruder);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_admin_can_view_any_task(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        Sanctum::actingAs($admin);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $task->id);
    }

    public function test_admin_can_update_any_task(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        Sanctum::actingAs($admin);

        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Edited by admin'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Edited by admin');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Edited by admin',
        ]);
    }

    public function test_admin_can_delete_any_task(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_guest_cannot_reach_any_task_endpoint(): void
    {
        $task = Task::factory()->create();

        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', ['title' => 'Guest task'])->assertUnauthorized();
        $this->getJson("/api/tasks/{$task->id}")->assertUnauthorized();
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Guest edit'])->assertUnauthorized();
        $this->deleteJson("/api/tasks/{$task->id}")->assertUnauthorized();
    }
}
