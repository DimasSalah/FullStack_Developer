<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = collect([
            ['name' => 'Admin User', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['name' => 'Project Manager', 'email' => 'manager@example.com', 'role' => 'manager'],
            ['name' => 'Backend Dev', 'email' => 'backend@example.com', 'role' => 'member'],
            ['name' => 'Frontend Dev', 'email' => 'frontend@example.com', 'role' => 'member'],
            ['name' => 'QA Analyst', 'email' => 'qa@example.com', 'role' => 'member'],
        ])->map(fn ($user) => User::create($user + ['password' => Hash::make('password')]));

        $statuses = ['todo', 'in_progress', 'review', 'done', 'blocked'];
        $priorities = ['low', 'medium', 'high', 'urgent'];

        for ($i = 1; $i <= 15; $i++) {
            Task::create([
                'title' => "Task {$i}",
                'description' => "Sample task {$i} for the assessment backend.",
                'status' => $statuses[$i % count($statuses)],
                'priority' => $priorities[$i % count($priorities)],
                'assigned_user_id' => $users[$i % $users->count()]->id,
                'created_by' => $users[0]->id,
                'due_date' => now()->addDays($i)->toDateString(),
            ]);
        }

        Task::query()->limit(10)->get()->each(function (Task $task, int $index) use ($users) {
            TaskComment::create([
                'task_id' => $task->id,
                'user_id' => $users[$index % $users->count()]->id,
                'comment' => "Comment {$index} for {$task->title}.",
                'created_at' => now()->subMinutes($index),
            ]);
        });
    }
}
