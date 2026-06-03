<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaskAttachmentService
{
    public function store(Task $task, UploadedFile $file): TaskAttachment
    {
        $extension = $file->getClientOriginalExtension() ?: $file->extension();
        $name = Str::uuid().($extension ? '.'.$extension : '');
        $path = $file->storeAs("tasks/{$task->id}", $name, 'local');
        $latestVersion = (int) $task->attachments()->where('file_name', $file->getClientOriginalName())->max('version');

        return $task->attachments()->create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'version' => $latestVersion + 1,
            'scan_status' => 'pending',
            'uploaded_at' => now(),
        ]);
    }

    public function makeThumbnail(TaskAttachment $attachment): ?string
    {
        if (! str_starts_with($attachment->mime_type, 'image/')) {
            return null;
        }

        $source = Storage::disk('local')->path($attachment->file_path);
        $target = 'tasks/'.$attachment->task_id.'/thumbs/'.pathinfo($attachment->file_path, PATHINFO_FILENAME).'.jpg';
        $targetPath = Storage::disk('local')->path($target);

        if (! function_exists('imagecreatetruecolor')) {
            Storage::disk('local')->copy($attachment->file_path, $target);

            return $target;
        }

        $image = $this->imageFrom($source, $attachment->mime_type);

        if (! $image) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $thumbWidth = 320;
        $thumbHeight = max(1, (int) round($height * ($thumbWidth / max(1, $width))));
        $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);

        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
        imagejpeg($thumb, $targetPath, 82);
        imagedestroy($image);
        imagedestroy($thumb);

        return $target;
    }

    private function imageFrom(string $path, string $mime): mixed
    {
        return match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
            default => false,
        };
    }
}
