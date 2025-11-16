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
        $comments = $post->comments()->with('user:id,name')->get();
        return response()->json([
            'post_id' => $post->id,
            'comments' => $comments
        ], 200);
    }

    public function store(Request $request, Post $post)
    {
        // 1. التحقق من صحة البيانات
        $validatedData = $request->validate([
            'comment_text' => 'required|string|max:1000',
        ]);

        // 2. التحقق من المستخدم (إذا لم يكن الـ middleware يضمن ذلك)
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $userId = Auth::id(); // استخدام Auth::id() هو أكثر مباشرة

        // 3. إنشاء التعليق
        $comment = Comment::create([
            'comment_text' => $validatedData['comment_text'], // استخدام البيانات التي تم التحقق منها
            'post_id' => $post->id,
            'user_id' => $userId,
        ]);

        // 4. تحميل علاقة المستخدم (لإرجاعها كاملة)
        $comment->load('user:id,name');

        return response()->json([
            'message' => 'Comment added successfully.',
            'comment' => $comment
        ], 201);
    }
    // public function store(Request $request, Post $post)
    // {
    //     $userId = Auth::user()->id;
    //     $comment = Comment::create([
    //         'comment_text' => $request->comment_text,
    //         'post_id' => $post->id,
    //         'user_id' => $userId,
    //     ]);
    //     return response()->json([
    //         'message' => 'Comment added successfully.',
    //         'comment' => $comment
    //     ], 201);
    // }

    public function update(Request $request, Post $post, Comment $comment) // <=== استقبل Post $post
    {
        $userId = Auth::id(); // أكثر مباشرة

        // التحقق من الملكية
        if ($comment->user_id !== $userId) { // استخدم !==
            return response()->json(['message' => 'Unauthorized to update this comment.'], 403);
        }

        // (اختياري) التحقق من أن التعليق ينتمي للمنشور الصحيح
        if ($comment->post_id !== $post->id) {
            return response()->json(['message' => 'Comment does not belong to this post.'], 400);
        }

        // التحقق من صحة البيانات
        $validatedData = $request->validate([
            'comment_text' => 'required|string|max:1000',
        ]);

        // تحديث التعليق على الكائن $comment
        $comment->update($validatedData); // استخدم $comment->update()

        // تحميل علاقة المستخدم وإرجاع الاستجابة كاملة
        $comment->load('user:id,name');
        return response()->json([
            'message' => 'Comment updated successfully.',
            'comment' => $comment // ارجع الكائن المحدث
        ], 200);
    }
    // public function update(Request $request, Comment $comment)
    // {
    //     $userId = Auth::user()->id;
    //     if ($comment->user_id == $userId) {
    //         Comment::update([$request->comment_text]);
    //         return response()->json(['messame' => 'updating sucssesful', $comment], 200);
    //     }
    // }

    public function destroy(Post $post, Comment $comment) // <=== استقبل Post $post
    {
        $userId = Auth::id();

        // التحقق من الملكية
        if ($comment->user_id !== $userId) {
            return response()->json(['message' => 'Unauthorized to delete this comment.'], 403);
        }

        // (اختياري) التحقق من أن التعليق ينتمي للمنشور الصحيح
        if ($comment->post_id !== $post->id) {
            return response()->json(['message' => 'Comment does not belong to this post.'], 400);
        }

        $comment->delete();
        return response()->json(['message' => 'Comment deleted successfully.'], 200);
        // أو return response()->noContent();
    }
    // public function destroy(Comment $comment)
    // {
    //     $userId = Auth::user()->id;
    //     if ($comment->user_id == $userId) {
    //         $comment->delete();
    //         return response()->json(['message' => 'Comment deleted successfully.'], 200);
    //     }
    // }
}
