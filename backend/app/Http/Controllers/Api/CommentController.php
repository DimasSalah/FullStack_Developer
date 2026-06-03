<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        return response()->json($task->comments()->with('user:id,name,email')->latest('created_at')->paginate(20));
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:5000']]);

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'comment' => $data['comment'],
            'created_at' => now(),
        ]);

        return response()->json($comment->load('user:id,name,email'), 201);
    }
}
