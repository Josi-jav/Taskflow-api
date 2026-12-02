<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * A task belongs to a project, and a project belongs to a user, so access to
 * a task is decided by who owns its parent project.
 */
class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $this->owns($user, $task);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->owns($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->owns($user, $task);
    }

    private function owns(User $user, Task $task): bool
    {
        return (int) $task->project->user_id === (int) $user->id;
    }
}
