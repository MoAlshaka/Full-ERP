<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Account;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class VoucherController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index', 'show']),
            new Middleware('permission:create voucher', only: ['create', 'store']),
            new Middleware('permission:edit voucher', only: ['edit', 'update']),
            new Middleware('permission:delete voucher', only: ['destroy']),
        ];
    }
    protected VoucherService $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    public function index(Request $request)
    {
        $vouchers = Voucher::with(['customer', 'supplier', 'safeAccount'])
            ->latest()
            ->paginate(15);

        return view('tenant.vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        $customers = Customer::where('status', 1)->get();
        $suppliers = Supplier::where('status', 1)->get();

        // Safes/Banks: Children of Cash (1100 range) or Bank (1102)
        // For simplicity, select accounts where is_group is false and type is asset
        $safes = Account::where('is_group', false)
            ->whereIn('type', ['asset'])
            ->where(function ($q) {
                $q->where('code', 'like', '110%'); // Cash & Bank range in our standard COA
            })
            ->get();

        // Other accounts for general ledger (Expenses/Income)
        $otherAccounts = Account::where('is_group', false)
            ->whereIn('type', ['revenue', 'expense', 'asset', 'liability'])
            ->orderBy('code')
            ->get();

        return view('tenant.vouchers.create', compact('customers', 'suppliers', 'safes', 'otherAccounts'));
    }

    public function store(Request $request)
    {
        if (!$request->ajax()) abort(403);

        $validated = $request->validate([
            'type' => 'required|in:receipt,payment',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'safe_account_id' => 'required|exists:accounts,id',
            'target_type' => 'required|in:customer,supplier,other',
            'customer_id' => 'required_if:target_type,customer|exists:customers,id',
            'supplier_id' => 'required_if:target_type,supplier|exists:suppliers,id',
            'other_account_id' => 'required_if:target_type,other|exists:accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $voucher = $this->voucherService->processVoucher($validated);
            return response()->json([
                'success' => true,
                'message' => ___('Voucher processed successfully.'),
                'redirect' => route('tenant.vouchers.index'),
                'print_url' => route('tenant.vouchers.print', $voucher->id)
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(Voucher $voucher)
    {
        return $this->print($voucher);
    }

    public function print(Voucher $voucher)
    {
        $voucher->load(['customer', 'supplier', 'safeAccount', 'otherAccount']);
        return view('tenant.vouchers.print', compact('voucher'));
    }
}
