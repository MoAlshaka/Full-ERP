<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Rules\BelongsToTenant;
use App\Services\ExpenseService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view expenses', only: ['index', 'show']),
            new Middleware('permission:create expenses', only: ['create', 'store']),
            new Middleware('permission:delete expenses', only: ['destroy']),
        ];
    }

    public function __construct(
        protected ExpenseService $expenseService
    ) {}

    public function index(Request $request)
    {
        $query = Expense::with(['category', 'user'])->latest();

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }

        $expenses = $query->paginate(15);
        $categories = ExpenseCategory::where('status', 1)->get();

        return view('tenant.accounting.expenses.index', compact('expenses', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('status', 1)->get();
        $refNumber = $this->expenseService->nextReferenceNumber();

        return view('tenant.accounting.expenses.create', compact('categories', 'refNumber'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::id();

        $validated = $request->validate([
            'expense_category_id' => ['required', new BelongsToTenant('expense_categories')],
            'reference_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('expenses', 'reference_number')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $this->expenseService->createExpense(
            $validated,
            $request->file('attachment'),
            $tenantId
        );

        return redirect()->route('tenant.expenses.index')->with('success', ___('Expense recorded successfully.'));
    }

    public function show(Expense $expense)
    {
        return view('tenant.accounting.expenses.show', compact('expense'));
    }

    public function destroy(Expense $expense)
    {
        $this->expenseService->deleteExpense($expense);

        return redirect()->route('tenant.expenses.index')->with('success', ___('Expense deleted successfully.'));
    }
}
