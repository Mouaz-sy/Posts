<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{

    public function index(Post $post)
    {
        $comments = $post->comments()->where('status', 'approved')->with('user')->orderBy('created_at', 'desc')->get();
        $formattedComments = $comments->map(function ($comment) {
            return [
                'Comment_id' => $comment->id,
                'created_at' => $comment->created_at,
                'create_by' => $comment->user->name,
            ];
        });

        return response()->json([
            'post' => $post->body,
            'comments' => $formattedComments
        ], 200);
    }


    // public function index(Post $post)
    // {
    //     //$comments = $post->comments()->where('status','approved')->with('user')->orderBy('created_at', 'desc')->paginate(5);
    //     $comments = $post->comments()->where('status', 'approved')->with('user')->orderBy('created_at', 'desc')->paginate(5);
    //     return response()->json([
    //         'post' => $post->body,
    //         'comments' => $comments->user->name,
    //     ], 200);
    // }

    public function store(Request $request, Post $post)
    {
        $validatedData = $request->validate([
            'comment_text' => 'required|string|max:1000',
        ]);

        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $userId = Auth::id();
        $comment = Comment::create([
            'comment_text' => $validatedData['comment_text'],
            'post_id' => $post->id,
            'user_id' => $userId,
        ]);

        $comment->load('user:id,name');

        return response()->json([
            'message' => 'Comment added successfully.',
            'comment' => $comment
        ], 201);
    }


    public function update(Request $request, Post $post, Comment $comment)
    {
        $userId = Auth::id();
        if ($comment->user_id !== $userId) {
            return response()->json(['message' => 'Unauthorized to update this comment.'], 403);
        }

        if ($comment->post_id !== $post->id) {
            return response()->json(['message' => 'Comment does not belong to this post.'], 400);
        }


        $validatedData = $request->validate([
            'comment_text' => 'required|string|max:1000',
        ]);

        $comment->update($validatedData);

        $comment->load('user:id,name');
        return response()->json([
            'message' => 'Comment updated successfully.',
            'comment' => $comment
        ], 200);
    }

    public function destroy(Post $post, Comment $comment)
    {
        $userId = Auth::id();

        if ($comment->user_id !== $userId) {
            return response()->json(['message' => 'Unauthorized to delete this comment.'], 403);
        }

        if ($comment->post_id !== $post->id) {
            return response()->json(['message' => 'Comment does not belong to this post.'], 400);
        }

        $comment->delete();
        return response()->json(['message' => 'Comment deleted successfully.'], 200);
    }

    public function allComments()
    {
        $comments = Comment::with(['post:id,title', 'user:id,name'])->paginate(15);
        return response()->json([
            'message' => 'All comments retrieved successfully.',
            'comments' => $comments
        ], 200);
    }

    public function approve(Comment $comment)
    {
        $comment->status = 'approved';
        $comment->save();

        return response()->json([
            'message' => 'Comment approved successfully.',
            'comment' => $comment->load(['post:id,title', 'user:id,name'])
        ], 200);
    }

    public function adminDestroy(Comment $comment)
    {
        $comment->delete();
        return response()->json(['message' => 'Comment deleted successfully by admin.'], 200);
    }
}
