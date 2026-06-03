<?php

namespace App\Jobs;

use App\Models\TaskAttachment;
use App\Services\TaskAttachmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessTaskAttachment implements ShouldQueue
{
    use Queueable;

    public function __construct(public TaskAttachment $attachment) {}

    public function handle(TaskAttachmentService $service): void
    {
        $thumbnail = $service->makeThumbnail($this->attachment);

        $this->attachment->update([
            'thumbnail_path' => $thumbnail,
            'scan_status' => 'clean',
        ]);
    }
}
