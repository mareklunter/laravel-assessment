<?php

namespace App\Http\Controllers\Api;

use App\Events\CommentPosted;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Task $task)
    {
        $comments = $task->comments()->with('user:id,name')->latest()->get();

        return response()->json($comments);
    }

    public function store(Request $request, Task $task)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $comment = $task->comments()->create([
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        $comment->load('user:id,name', 'task:id,name');

        broadcast(new CommentPosted($comment));

        activity('task')
            ->performedOn($task)
            ->causedBy($request->user())
            ->withProperties(['comment_id' => $comment->id, 'message' => $comment->message])
            ->event('comment_added')
            ->log('comment added');

        return response()->json($comment, 201);
    }

    public function destroy(Request $request, Task $task, Comment $comment)
    {
        abort_if($comment->task_id !== $task->id, 404);
        abort_if($comment->user_id !== $request->user()->id, 403);

        $comment->delete();

        return response()->json(null, 204);
    }
}
