<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ExpenseCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view expenses', only: ['index', 'show']),
            new Middleware('permission:manage accounting', only: ['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    public function index()
    {
        $categories = ExpenseCategory::latest()->paginate(15);
        return view('tenant.accounting.expense_categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        ExpenseCategory::create($request->only('name', 'description'));

        return back()->with('success', ___('Expense category created successfully.'));
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $expenseCategory->update($request->only('name', 'description'));

        return back()->with('success', ___('Expense category updated successfully.'));
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        if ($expenseCategory->expenses()->exists()) {
            return back()->with('error', ___('Cannot delete category because it has expenses associated with it.'));
        }

        $expenseCategory->delete();
        return back()->with('success', ___('Expense category deleted successfully.'));
    }

    public function toggleStatus(ExpenseCategory $expenseCategory)
    {
        $expenseCategory->update(['status' => !$expenseCategory->status]);
        return back()->with('success', ___('Status updated successfully.'));
    }
}
