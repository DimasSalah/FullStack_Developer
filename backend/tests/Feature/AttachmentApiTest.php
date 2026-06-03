<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_can_be_uploaded(): void
    {
        Queue::fake();
        Storage::fake('local');

        $user = User::factory()->create(['password' => Hash::make('password')]);
        $task = Task::create([
            'title' => 'Upload target',
            'status' => 'todo',
            'priority' => 'medium',
            'created_by' => $user->id,
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('access_token');

        $path = $this->withToken($token)
            ->postJson("/api/tasks/{$task->id}/attachments", [
                'file' => UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf'),
            ])
            ->assertCreated()
            ->json('file_path');

        Storage::disk('local')->assertExists($path);
    }
}
