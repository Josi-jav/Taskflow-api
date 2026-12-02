<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/projects', [
            'name' => 'Website redesign',
            'description' => 'Refresh the marketing site.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Website redesign');

        $this->assertDatabaseHas('projects', [
            'name' => 'Website redesign',
            'user_id' => $user->id,
        ]);
    }

    public function test_project_name_is_required(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projects', ['description' => 'No name given'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_index_returns_only_the_authenticated_users_projects(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(2)->for($user)->create();
        Project::factory()->create(); // belongs to someone else

        Sanctum::actingAs($user);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_index_includes_task_counts_and_supports_search(): void
    {
        $user = User::factory()->create();
        $alpha = Project::factory()->for($user)->create(['name' => 'Alpha launch']);
        Project::factory()->for($user)->create(['name' => 'Billing cleanup']);
        Task::factory()->count(3)->for($alpha)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/projects?search=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alpha launch')
            ->assertJsonPath('data.0.tasks_count', 3);
    }

    public function test_user_can_view_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $project->id);
    }

    public function test_user_cannot_view_another_users_project(): void
    {
        $project = Project::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_user_can_update_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$project->id}", ['name' => 'Renamed project'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed project');
    }

    public function test_user_cannot_update_another_users_project(): void
    {
        $project = Project::factory()->create(['name' => 'Original']);

        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/projects/{$project->id}", ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Original']);
    }

    public function test_deleting_a_project_also_deletes_its_tasks(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory()->count(2)->for($project)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/projects/{$project->id}")->assertNoContent();

        $this->assertModelMissing($project);
        $this->assertDatabaseMissing('tasks', ['project_id' => $project->id]);
    }

    public function test_user_cannot_delete_another_users_project(): void
    {
        $project = Project::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();

        $this->assertModelExists($project);
    }
}
