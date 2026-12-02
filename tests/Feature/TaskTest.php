<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private function userWithProject(): array
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        return [$user, $project];
    }

    public function test_user_can_create_a_task_with_default_status(): void
    {
        [$user, $project] = $this->userWithProject();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", [
            'title' => 'Design the schema',
            'due_date' => now()->addWeek()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Design the schema')
            ->assertJsonPath('data.status', 'todo');

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'title' => 'Design the schema',
        ]);
    }

    public function test_task_creation_validates_input(): void
    {
        [$user, $project] = $this->userWithProject();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", [
            'status' => 'not-a-real-status',
            'due_date' => now()->subDay()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'status', 'due_date']);
    }

    public function test_user_cannot_create_a_task_in_another_users_project(): void
    {
        $project = Project::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Sneaky task'])
            ->assertForbidden();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        [$user, $project] = $this->userWithProject();
        Task::factory()->count(2)->for($project)->create();
        Task::factory()->done()->for($project)->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson("/api/projects/{$project->id}/tasks?status=done")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'done');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        [$user, $project] = $this->userWithProject();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks?status=banana")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_user_cannot_list_tasks_of_another_users_project(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/projects/{$project->id}/tasks")->assertForbidden();
    }

    public function test_user_can_view_and_update_own_task(): void
    {
        [$user, $project] = $this->userWithProject();
        $task = Task::factory()->for($project)->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $task->id);

        $this->putJson("/api/tasks/{$task->id}", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'in_progress']);
    }

    public function test_task_update_rejects_invalid_status(): void
    {
        [$user, $project] = $this->userWithProject();
        $task = Task::factory()->for($project)->create();

        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$task->id}", ['status' => 'finished-ish'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_user_cannot_access_another_users_task(): void
    {
        $task = Task::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/tasks/{$task->id}")->assertForbidden();
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Hijacked'])->assertForbidden();
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();

        $this->assertModelExists($task);
    }

    public function test_user_can_delete_own_task(): void
    {
        [$user, $project] = $this->userWithProject();
        $task = Task::factory()->for($project)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();

        $this->assertModelMissing($task);
    }
}
