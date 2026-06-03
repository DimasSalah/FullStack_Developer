<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Jobs\SendTaskAssignedNotification;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Task::query()->with([
            'assignee:id,name,email',
            'creator:id,name,email',
            'attachments:id,task_id,file_name,file_path,thumbnail_path,file_size,mime_type,version,scan_status,uploaded_at',
        ]);

        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));
        $query->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')));
        $query->when($request->filled('assigned_user_id'), fn ($q) => $q->where('assigned_user_id', $request->integer('assigned_user_id')));
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = '%'.$request->string('search')->toString().'%';
            $q->where(fn ($sub) => $sub->where('title', 'like', $search)->orWhere('description', 'like', $search));
        });

        $sortBy = in_array($request->query('sort_by'), ['title', 'status', 'priority', 'due_date', 'created_at'], true)
            ? $request->query('sort_by')
            : 'created_at';
        $direction = $request->query('sort_direction') === 'asc' ? 'asc' : 'desc';

        return response()->json($query->orderBy($sortBy, $direction)->paginate($request->integer('per_page', 15)));
    }

    public function store(TaskRequest $request): JsonResponse
    {
        $task = Task::create($request->validated() + ['created_by' => $request->user()->id]);

        if ($task->assigned_user_id) {
            SendTaskAssignedNotification::dispatch($task);
        }

        return response()->json($task->load([
            'assignee:id,name,email',
            'creator:id,name,email',
            'attachments:id,task_id,file_name,file_path,thumbnail_path,file_size,mime_type,version,scan_status,uploaded_at',
        ]), 201);
    }

    public function update(TaskRequest $request, Task $task): JsonResponse
    {
        if (! $this->canManage($request, $task)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $before = $task->assigned_user_id;
        $task->update($request->validated());

        if ($task->assigned_user_id && $task->assigned_user_id !== $before) {
            SendTaskAssignedNotification::dispatch($task);
        }

        return response()->json($task->load([
            'assignee:id,name,email',
            'creator:id,name,email',
            'attachments:id,task_id,file_name,file_path,thumbnail_path,file_size,mime_type,version,scan_status,uploaded_at',
        ]));
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        if (! $this->canManage($request, $task)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $task->delete();

        return response()->json(status: 204);
    }

    private function canManage(Request $request, Task $task): bool
    {
        return $request->user()->role === 'admin' || $request->user()->id === $task->created_by;
    }
}
