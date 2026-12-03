<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60', 'unique:categories,name'],
            'slug' => ['required', 'string', 'max:70', 'unique:categories,slug'],
        ]);
        $category = Category::create([
            'name' => trim($data['name']),
            'slug' => $data['slug'],
        ]);

        return response()->json(['data' => $category], 201);
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}
