<?php

namespace App\Jobs;

use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExportTasksCsv implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $path = 'exports/tasks.csv') {}

    public function handle(): void
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['id', 'title', 'status', 'priority', 'assigned_user_id', 'due_date']);

        Task::query()->orderBy('id')->chunk(200, function ($tasks) use ($stream) {
            foreach ($tasks as $task) {
                fputcsv($stream, [$task->id, $task->title, $task->status, $task->priority, $task->assigned_user_id, $task->due_date]);
            }
        });

        rewind($stream);
        Storage::disk('local')->put($this->path, stream_get_contents($stream));
        fclose($stream);
    }
}
