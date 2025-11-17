<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use App\Jobs\SendNewPostNotification;

class PostController extends Controller
{

    public function index()
    {
        $postsPaginator = Post::with('user', 'categories')
            ->orderBy('created_at', 'desc')
            ->paginate(5);

        $formattedPostsData = $postsPaginator->map(function ($post) {
            return [
                'id' => $post->id,
                'title' => $post->title,
                'body_excerpt' => \Illuminate\Support\Str::limit($post->body, 150),
                'author' => $post->user->name,
                'categories' => $post->category_id,
                'created_at' => $post->created_at->toDateTimeString(),
                'view_link' => route('posts.show', $post->id),
            ];
        });

        return response()->json([
            'data' => $formattedPostsData,
            'pagination' => [
                'current_page' => $postsPaginator->currentPage(),
                'last_page' => $postsPaginator->lastPage(),
                'per_page' => $postsPaginator->perPage(),
                'total' => $postsPaginator->total(),
                'first_page_url' => $postsPaginator->url(1),
                'last_page_url' => $postsPaginator->url($postsPaginator->lastPage()),
                'next_page_url' => $postsPaginator->nextPageUrl(),
            ],
        ], 200);
    }

    public function store(Request $request)
    {
        $userId = Auth::user()->id;

        $validatedData = $request->validate([
            'title' => 'required|string|max:1000',
            'body' => 'required|string|max:1000',
        ]);

        $post = Post::create([
            'title' => $validatedData['title'],
            'body' => $validatedData['body'],
            'user_id' => $userId,
            'category_id' => $request->category_id,
        ]);

        $formattedPost = [
            'id' => $post->id,
            'title' => $post->title,
            'body' => $post->body,
            'user_id' => $userId,
            'category' => Category::where('id', $post->category_id)->get('name'),
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
        ];

        return response()->json($formattedPost, 201);
    }


    public function show(Post $post)
    {
        $formattedPost = [
            'id' => $post->id,
            'title' => $post->title,
            'body' => $post->body,
            'user_id' => $post->user_id,
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
        ];

        return response()->json($formattedPost);
    }


    public function update(Request $request, Post $post)
    {
        $userId = Auth::user()->id;
        $userRole = Auth::user()->role;
        $validatedData = $request->validate([
            'title' => 'required|string|max:1000',
            'body' => 'required|string|max:1000',
        ]);
        if ($post->user_id === $userId || $userRole === 'admin') {
            $post->update([
                'title' => $validatedData['title'],
                'body' => $validatedData['body'],
                'user_id' => $userId,
            ]);

            $formattedPost = [
                'id' => $post->id,
                'title' => $post->title,
                'body' => $post->body,
                'user_id' => $post->user_id,
                'created_at' => $post->created_at,
                'updated_at' => $post->updated_at,
            ];
            return response()->json(['massage' => 'Editing Succecfuly', $formattedPost]);
        } else return response()->json(['massage' => 'You Cannt Edit The Post'], 403);
    }

    public function destroy(Post $post)
    {
        $userId = Auth::user()->id;
        $userRole = Auth::user()->role;
        if ($post->user_id === $userId || $userRole === 'admin') {
            $post->delete();
            return response()->json(['massage' => 'Post Was Deleted'], 200);
        } else return response()->json(['massage' => 'You Cannt Delete The Post'], 403);
    }
}
