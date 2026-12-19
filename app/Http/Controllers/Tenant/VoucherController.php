<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Account;
use App\Rules\BelongsToTenant;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class VoucherController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index', 'show', 'print']),
            new Middleware('permission:create voucher', only: ['create', 'store']),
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

        // Safes/Banks: built from resolved cash & bank mappings (never excluding remapped codes)
        $tenantId = \App\Support\TenantContext::id();
        /** @var \App\Services\AccountResolver $resolver */
        $resolver = app(\App\Services\AccountResolver::class);
        $safeIds = [];
        foreach (['cash', 'bank'] as $key) {
            try {
                $safeIds[] = (int) $resolver->resolve($key, null, null, $tenantId)->id;
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if (\App\Models\AccountMapping::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists()) {
                    throw $e;
                }
            }
        }

        // Also keep standard 1101 / 1102 leaf accounts available if present
        $legacySafeIds = Account::where('is_group', false)
            ->where('type', 'asset')
            ->whereIn('code', ['1101', '1102'])
            ->pluck('id')
            ->all();

        $allSafeIds = array_values(array_unique(array_merge($safeIds, $legacySafeIds)));

        $safes = Account::where('is_group', false)
            ->whereIn('id', $allSafeIds)
            ->whereNotIn('code', ['1103', '2101'])
            ->orderBy('code')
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
            'safe_account_id' => ['required', new BelongsToTenant('accounts')],
            'target_type' => 'required|in:customer,supplier,other',
            'customer_id' => ['required_if:target_type,customer', 'nullable', new BelongsToTenant('customers')],
            'supplier_id' => ['required_if:target_type,supplier', 'nullable', new BelongsToTenant('suppliers')],
            'other_account_id' => ['required_if:target_type,other', 'nullable', new BelongsToTenant('accounts')],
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
