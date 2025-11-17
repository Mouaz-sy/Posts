<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;

class CategoryPostController extends Controller
{

    public function indexForPost(Post $post)
    {
        return response()->json($post->categories, 200);
    }

    public function attachCategories(Request $request, Post $post)
    {
        $validatedData = $request->validate([
            'category_ids' => 'required|array',
            'category_ids.*' => 'exists:categories,id',
        ]);

        $post->categories()->syncWithoutDetaching($validatedData['category_ids']);

        return response()->json(['message' => 'Categories attached successfully', 'post' => $post->load('categories')], 200);
    }

    public function detachCategory(Post $post, Category $category)
    {
        if (!$post->categories->contains($category->id)) {
            return response()->json(['message' => 'Category not attached to this post'], 404);
        }
        $post->categories()->detach($category->id);

        return response()->json(['message' => "Category '{$category->name}' detached from post successfully"], 200);
    }
}
