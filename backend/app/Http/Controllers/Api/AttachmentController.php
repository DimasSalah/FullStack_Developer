<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentUploadRequest;
use App\Jobs\ProcessTaskAttachment;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Services\TaskAttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(AttachmentUploadRequest $request, Task $task, TaskAttachmentService $service): JsonResponse
    {
        $attachment = $service->store($task, $request->file('file'));

        ProcessTaskAttachment::dispatch($attachment);

        return response()->json($attachment, 201);
    }

    public function download(TaskAttachment $attachment): StreamedResponse
    {
        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    public function destroy(TaskAttachment $attachment): JsonResponse
    {
        Storage::disk('local')->delete(array_filter([$attachment->file_path, $attachment->thumbnail_path]));
        $attachment->delete();

        return response()->json(status: 204);
    }
}
