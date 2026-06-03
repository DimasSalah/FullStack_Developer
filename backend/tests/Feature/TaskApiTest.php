<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');
    }

    public function test_tasks_can_be_created_listed_and_updated(): void
    {
        Queue::fake();

        $creator = User::factory()->create(['password' => Hash::make('password'), 'role' => 'admin']);
        $assignee = User::factory()->create();
        $token = $this->tokenFor($creator);

        $taskId = $this->withToken($token)->postJson('/api/tasks', [
            'title' => 'Build API',
            'description' => 'Core task endpoints',
            'status' => 'todo',
            'priority' => 'high',
            'assigned_user_id' => $assignee->id,
            'due_date' => now()->addDay()->toDateString(),
        ])->assertCreated()->json('id');

        TaskAttachment::create([
            'task_id' => $taskId,
            'file_name' => 'spec.pdf',
            'file_path' => 'tasks/1/spec.pdf',
            'file_size' => 120,
            'mime_type' => 'application/pdf',
            'scan_status' => 'clean',
            'uploaded_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/tasks?status=todo&sort_by=due_date&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Build API')
            ->assertJsonPath('data.0.attachments.0.file_name', 'spec.pdf');

        $this->withToken($token)->putJson("/api/tasks/{$taskId}", [
            'title' => 'Build API v2',
            'description' => 'Updated',
            'status' => 'in_progress',
            'priority' => 'urgent',
            'assigned_user_id' => $assignee->id,
            'due_date' => now()->addDays(2)->toDateString(),
        ])->assertOk()->assertJsonPath('title', 'Build API v2');
    }

    public function test_comments_can_be_created(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $task = Task::create([
            'title' => 'Comment target',
            'status' => 'todo',
            'priority' => 'medium',
            'created_by' => $user->id,
        ]);

        $this->withToken($this->tokenFor($user))
            ->postJson("/api/tasks/{$task->id}/comments", ['comment' => 'Looks good.'])
            ->assertCreated()
            ->assertJsonPath('comment', 'Looks good.');
    }
}
