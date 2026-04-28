<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BrandController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view inventory', only: ['index', 'show']),
            new Middleware('permission:manage brands', only: ['store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index(Request $request)
    {
        $query = Brand::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $brands = $query->latest()->paginate(10)->withQueryString();
        return view('tenant.brands.index', compact('brands'));
    }

    public function store(Request $request)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'status' => 'required|boolean'
        ]);

        Brand::create($validated);
        return response()->json(['message' => ___('Brand created successfully.')]);
    }

    public function show(Brand $brand)
    {
        return view('tenant.brands.show', compact('brand'));
    }

    public function edit(Brand $brand)
    {
        $brand->name_translations = $brand->getTranslations('name');
        return response()->json(['data' => $brand]);
    }

    public function update(Request $request, Brand $brand)
    {
        if(!$request->ajax()) abort(403);

        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
            'status' => 'required|boolean'
        ]);

        $brand->update($validated);
        return response()->json(['message' => ___('Brand updated successfully.')]);
    }

    public function destroy(Brand $brand, Request $request)
    {
        $brand->delete();
        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }
    public function toggleStatus(Brand $brand, Request $request)
    {
        if(!$request->ajax()) abort(403);
        $brand->status = !$brand->status;
        $brand->save();
        return response()->json(['message' => ___('Status updated successfully.')]);
    }
}
