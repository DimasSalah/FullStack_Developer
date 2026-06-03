<?php

namespace App\Jobs;

use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendTaskAssignedNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task) {}

    public function handle(): void
    {
        $this->task->loadMissing('assignee', 'creator');

        Log::info('Task assignment notification queued.', [
            'task_id' => $this->task->id,
            'assigned_to' => $this->task->assignee?->email,
            'created_by' => $this->task->creator?->email,
        ]);
    }
}
