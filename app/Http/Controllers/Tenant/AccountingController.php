<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalItem;
use App\Rules\BelongsToTenant;
use App\Services\AccountingService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AccountingController extends Controller implements HasMiddleware
{
    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view coa', only: ['coa', 'mappingsIndex']),
            new Middleware('permission:manage accounting', only: ['storeAccount', 'updateAccount', 'toggleAccountStatus', 'mappingsUpdate', 'mappingsInstallDefaults']),
            new Middleware('permission:view ledger', only: ['ledger']),
            new Middleware('permission:view reports', only: ['trialBalance', 'profitAndLoss', 'balanceSheet', 'cashFlowStatement']),
        ];
    }

    /**
     * Display the Chart of Accounts.
     */
    public function coa()
    {
        $accounts = Account::whereNull('parent_id')
            ->with('children.children.children')
            ->orderBy('code')
            ->get();

        $parentAccounts = Account::where('is_group', true)->orderBy('code')->get();

        return view('tenant.accounting.coa', compact('accounts', 'parentAccounts'));
    }

    /**
     * Create a new account in the tenant's Chart of Accounts.
     */
    public function storeAccount(Request $request)
    {
        $tenantId = TenantContext::id();

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('accounts', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => 'required|array',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,cogs,expense',
            'parent_id' => ['nullable', new BelongsToTenant('accounts')],
            'is_group' => 'nullable|boolean',
        ]);

        $account = Account::create([
            'tenant_id' => $tenantId,
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'parent_id' => $validated['parent_id'] ?? null,
            'is_group' => (bool) ($validated['is_group'] ?? false),
            'status' => true,
        ]);

        cache()->forget("account_{$tenantId}_{$account->code}");
        app(\App\Services\AccountResolver::class)->clearCache($tenantId);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Account created successfully.'), 'data' => $account], 201);
        }

        return redirect()->route('tenant.accounting.coa')->with('success', ___('Account created successfully.'));
    }

    /**
     * Update an existing account in the tenant's Chart of Accounts.
     */
    public function updateAccount(Request $request, Account $account)
    {
        $tenantId = TenantContext::id();

        $validated = $request->validate([
            'name' => 'required|array',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'parent_id' => ['nullable', new BelongsToTenant('accounts'), 'not_in:' . $account->id],
            'status' => 'nullable|boolean',
        ]);

        $account->update([
            'name' => $validated['name'],
            'parent_id' => $validated['parent_id'] ?? $account->parent_id,
            'status' => array_key_exists('status', $validated) ? (bool) $validated['status'] : $account->status,
        ]);

        cache()->forget("account_{$tenantId}_{$account->code}");
        app(\App\Services\AccountResolver::class)->clearCache($tenantId);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Account updated successfully.'), 'data' => $account]);
        }

        return redirect()->route('tenant.accounting.coa')->with('success', ___('Account updated successfully.'));
    }

    /**
     * Toggle active status of a COA account.
     */
    public function toggleAccountStatus(Account $account)
    {
        $account->update(['status' => !$account->status]);
        cache()->forget("account_{$account->tenant_id}_{$account->code}");
        app(\App\Services\AccountResolver::class)->clearCache((int) $account->tenant_id);

        return response()->json(['message' => ___('Account status updated.'), 'status' => $account->status]);
    }

    /**
     * Display the General Ledger for a specific account.
     */
    public function ledger(Request $request)
    {
        $accounts = Account::where('is_group', false)->orderBy('code')->get();
        $selectedAccount = null;
        $entries = collect();

        if ($request->filled('account_id')) {
            $selectedAccount = Account::find($request->account_id);
            $entries = JournalItem::with('entry')
                ->where('account_id', $request->account_id)
                ->when($request->filled('from_date'), function ($q) use ($request) {
                    $q->whereHas('entry', fn($e) => $e->where('date', '>=', $request->from_date));
                })
                ->when($request->filled('to_date'), function ($q) use ($request) {
                    $q->whereHas('entry', fn($e) => $e->where('date', '<=', $request->to_date));
                })
                ->get();
        }

        return view('tenant.accounting.ledger', compact('accounts', 'selectedAccount', 'entries'));
    }

    /**
     * Display the Trial Balance report.
     */
    public function trialBalance(Request $request)
    {
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        $dateConstraint = function ($q) use ($fromDate, $toDate) {
            if ($fromDate || $toDate) {
                $q->whereHas('entry', function ($e) use ($fromDate, $toDate) {
                    if ($fromDate) {
                        $e->where('date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $e->where('date', '<=', $toDate);
                    }
                });
            }
        };

        $accounts = Account::select('id', 'code', 'name', 'type')
            ->withSum(['journalItems as total_debit' => $dateConstraint], 'debit')
            ->withSum(['journalItems as total_credit' => $dateConstraint], 'credit')
            ->where('is_group', false)
            ->orderBy('code')
            ->get();

        return view('tenant.accounting.trial_balance', compact('accounts', 'fromDate', 'toDate'));
    }

    /**
     * Display the Profit & Loss report (Income Statement).
     */
    public function profitAndLoss(Request $request)
    {
        $periods = \App\Models\FiscalPeriod::orderByDesc('starts_on')->get();
        $selectedPeriod = null;

        if ($request->filled('fiscal_period_id')) {
            $selectedPeriod = $periods->firstWhere('id', (int) $request->get('fiscal_period_id'));
        } elseif (!$request->filled('from_date') && !$request->filled('to_date')) {
            $today = date('Y-m-d');
            $selectedPeriod = $periods->first(fn ($p) => $p->status === 'open'
                && $p->starts_on->format('Y-m-d') <= $today
                && $p->ends_on->format('Y-m-d') >= $today)
                ?? $periods->firstWhere('status', 'open');
        }

        $report = $this->accountingService->getProfitAndLoss(
            $request->get('from_date'),
            $request->get('to_date'),
            $selectedPeriod
        );

        $revenues = $report['revenues'];
        $cogs = $report['cogs'];
        $expenses = $report['expenses'];
        $fromDate = $report['from_date'];
        $toDate = $report['to_date'];

        return view('tenant.accounting.profit_loss', compact('revenues', 'cogs', 'expenses', 'fromDate', 'toDate', 'periods', 'selectedPeriod'));
    }

    /**
     * Display the Balance Sheet report.
     */
    public function balanceSheet(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));
        $balanceSheet = $this->accountingService->getBalanceSheet($date);

        return view('tenant.accounting.balance_sheet', compact('balanceSheet', 'date'));
    }

    /**
     * Display the Cash Flow Statement report.
     */
    public function cashFlowStatement(Request $request)
    {
        $fromDate = $request->get('from_date', date('Y-m-01'));
        $toDate = $request->get('to_date', date('Y-m-d'));
        $cashFlow = $this->accountingService->getCashFlowStatement($fromDate, $toDate);

        return view('tenant.accounting.cash_flow', compact('cashFlow', 'fromDate', 'toDate'));
    }

    /**
     * Display the Account Determination / Mappings screen.
     */
    public function mappingsIndex()
    {
        $tenantId = TenantContext::id();
        $accounts = Account::where('is_group', false)->orderBy('code')->get();
        $mappings = \App\Models\AccountMapping::with('account')
            ->where('tenant_id', $tenantId)
            ->whereNull('product_category_id')
            ->whereNull('warehouse_id')
            ->get()
            ->keyBy('key');

        $keys = array_keys(\App\Services\AccountResolver::DEFAULT_LEGACY_CODES);

        return view('tenant.accounting.mappings', compact('accounts', 'mappings', 'keys'));
    }

    /**
     * Save default account mappings for the current tenant.
     */
    public function mappingsUpdate(Request $request)
    {
        $tenantId = TenantContext::id();
        $allowedKeys = array_keys(\App\Services\AccountResolver::DEFAULT_LEGACY_CODES);

        $validated = $request->validate([
            'mappings' => 'required|array',
            'mappings.*' => ['nullable', new BelongsToTenant('accounts')],
        ]);

        foreach ($validated['mappings'] as $key => $accountId) {
            if (!in_array($key, $allowedKeys, true) || empty($accountId)) {
                continue;
            }

            $scopeHash = \App\Models\AccountMapping::makeScopeHash($key, null, null);
            \App\Models\AccountMapping::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => $tenantId, 'scope_hash' => $scopeHash],
                [
                    'key' => $key,
                    'product_category_id' => null,
                    'warehouse_id' => null,
                    'account_id' => (int) $accountId,
                ]
            );
        }

        app(\App\Services\AccountResolver::class)->clearCache($tenantId);

        return redirect()->route('tenant.accounting.mappings.index')
            ->with('success', ___('Account mappings updated successfully.'));
    }

    /**
     * Install or restore default account mappings for the current tenant.
     */
    public function mappingsInstallDefaults()
    {
        $tenantId = TenantContext::id();
        \Database\Seeders\StandardCOASeeder::seedForTenant($tenantId);
        $resolver = app(\App\Services\AccountResolver::class);
        $resolver->installDefaultsForTenant($tenantId, true);
        $skipped = $resolver->getLastSkippedKeys();

        if (!empty($skipped)) {
            $list = collect($skipped)->map(fn ($s) => "{$s['key']} ({$s['account_code']})")->implode(', ');
            return redirect()->route('tenant.accounting.mappings.index')
                ->with('mappings_skipped', $skipped)
                ->with('warning', ___('Default mappings restored, except keys with posted ledger history:') . ' ' . $list);
        }

        return redirect()->route('tenant.accounting.mappings.index')
            ->with('success', ___('Default account mappings installed successfully.'));
    }
}
