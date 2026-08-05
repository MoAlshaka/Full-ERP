<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Rules\BelongsToTenant;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show']),
            new Middleware('permission:manage categories', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index(Request $request)
    {
        $query = Category::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $categories = $query->latest()->paginate(10)->withQueryString();
        $parents = Category::whereNull('parent_id')->get();
        return view('tenant.categories.index', compact('categories', 'parents'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'parent_id' => ['nullable', new BelongsToTenant('categories')],
            'status' => 'required|boolean'
        ]);

        Category::create($validated);
        return response()->json(['message' => ___('Category created successfully.')]);
    }

    public function show(Category $category)
    {
        return view('tenant.categories.show', compact('category'));
    }

    public function edit(Category $category)
    {
        $category->name_translations = $category->getTranslations('name');
        return response()->json(['data' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'parent_id' => ['nullable', new BelongsToTenant('categories')],
            'status' => 'required|boolean'
        ]);

        $category->update($validated);
        return response()->json(['message' => ___('Category updated successfully.')]);
    }

    public function destroy(Category $category, Request $request)
    {
        if ($category->children()->count() > 0) {
            if($request->ajax()) {
                return response()->json(['message' => ___('Cannot delete category because it has subcategories.')], 403);
            }
            return back()->with('error', ___('Cannot delete category because it has subcategories.'));
        }

        $category->delete();
        
        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }
    public function toggleStatus(Category $category, Request $request)
    {
        if(!$request->ajax()) abort(403);
        $category->status = !$category->status;
        $category->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }
}
