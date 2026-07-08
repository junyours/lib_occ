<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Book; // Add this if needed for eager loading
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // List all categories
    public function index()
    {
        $categories = Category::withCount('books')->orderBy('name')->paginate(20);
        $totalCategories = Category::count();
        return view('admin.categories.index', compact('categories', 'totalCategories'));
    }

    // Show a single category with its books
    public function show(Category $category)
    {
        // Eager load books with their category (optional) and paginate
        $books = $category->books()->with('category')->latest()->paginate(15);
        return view('admin.categories.show', compact('category', 'books'));
    }

    // Show edit form
    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    // Update category
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id
        ]);
        $category->update(['name' => $request->name]);
        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    // Store category (handles both AJAX from book form and normal form submission)
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories'
        ]);

        $category = Category::create(['name' => $request->name]);

        // If the request expects JSON (AJAX from book form)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'id' => $category->id,
                'name' => $category->name
            ], 201);
        }

        // Otherwise redirect (normal form submission)
        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }
}