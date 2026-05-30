<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view expenses', only: ['index', 'show']),
            new Middleware('permission:create expenses', only: ['create', 'store']),
            new Middleware('permission:edit expenses', only: ['edit', 'update']),
            new Middleware('permission:delete expenses', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Expense::with(['category', 'user'])->latest();

        if ($request->has('category_id') && $request->category_id != '') {
            $query->where('expense_category_id', $request->category_id);
        }

        if ($request->has('start_date') && $request->start_date != '') {
            $query->whereDate('date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date != '') {
            $query->whereDate('date', '<=', $request->end_date);
        }

        $expenses = $query->paginate(15);
        $categories = ExpenseCategory::where('status', 1)->get();

        return view('tenant.accounting.expenses.index', compact('expenses', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('status', 1)->get();
        // Generate next ref number
        $lastE = Expense::latest('id')->first();
        $nextId = $lastE ? $lastE->id + 1 : 1;
        $refNumber = 'EXP-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

        return view('tenant.accounting.expenses.create', compact('categories', 'refNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'reference_number' => 'required|unique:expenses,reference_number',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);

        $data = $request->except('attachment');
        $data['user_id'] = auth()->id();

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('expenses', 'public');
        }

        Expense::create($data);

        return redirect()->route('tenant.expenses.index')->with('success', ___('Expense recorded successfully.'));
    }

    public function show(Expense $expense)
    {
        return view('tenant.accounting.expenses.show', compact('expense'));
    }

    public function destroy(Expense $expense)
    {
        if ($expense->attachment) {
            Storage::disk('public')->delete($expense->attachment);
        }

        $expense->delete();
        return redirect()->route('tenant.expenses.index')->with('success', ___('Expense deleted successfully.'));
    }
}
