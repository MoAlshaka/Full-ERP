<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;

class AccountingService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService
    ) {}

    /**
     * Create a balanced journal entry.
     * 
     * @param string $date
     * @param string $description
     * @param array $items Array of ['account_id', 'debit', 'credit', 'description']
     * @param string|null $referenceNo
     * @param string $type manual or auto
     * @return JournalEntry
     */
    public function createEntry($date, $description, array $items, $referenceNo = null, $type = 'auto')
    {
        $sumDebit = collect($items)->sum('debit');
        $sumCredit = collect($items)->sum('credit');

        // Allow for tiny floating point differences if any, but ideally they should be exact
        if (abs($sumDebit - $sumCredit) > 0.0001) {
            throw new \Exception(___('Unbalanced Journal Entry: Debit (') . $sumDebit . ') ' . ___('must equal Credit (') . $sumCredit . ')');
        }

        return DB::transaction(function () use ($date, $description, $items, $referenceNo, $type) {
            $tenantId = TenantContext::optional();

            if (!$tenantId) {
                throw new \Exception(___('Tenant ID is required for journal entry'));
            }

            if (empty($referenceNo) && $type === 'manual') {
                $referenceNo = $this->documentNumberService->nextJournalEntry($tenantId);
            }

            $entry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'date' => $date,
                'reference_no' => $referenceNo,
                'description' => $description,
                'type' => $type,
                'user_id' => Auth::id()
            ]);

            foreach ($items as $item) {
                JournalItem::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => $item['account_id'],
                    'debit'            => $item['debit'] ?? 0,
                    'credit'           => $item['credit'] ?? 0,
                    'cost_center_id'   => $item['cost_center_id'] ?? null,
                    'description'      => $item['description'] ?? null
                ]);
            }

            return $entry;
        });
    }

    /**
     * Validate manual journal lines before posting.
     *
     * @return string|null Error message, or null when valid.
     */
    public function validateManualJournalLines(array $lines): ?string
    {
        $totalDebit = collect($lines)->sum(fn ($line) => floatval($line['debit'] ?? 0));
        $totalCredit = collect($lines)->sum(fn ($line) => floatval($line['credit'] ?? 0));

        if (abs($totalDebit - $totalCredit) > 0.001) {
            return ___('Unbalanced entry: Total Debit') . " ({$totalDebit}) ≠ " . ___('Total Credit') . " ({$totalCredit})";
        }

        $tenantId = TenantContext::optional();
        $controlAccountIds = [];
        if ($tenantId) {
            $resolver = app(AccountResolver::class);
            foreach (['ar', 'ap'] as $key) {
                try {
                    $controlAccountIds[] = (int) $resolver->resolve($key, null, null, $tenantId)->id;
                } catch (\Throwable $e) {
                    // Fallback handled by code check below
                }
            }
        }

        $lineAccountIds = collect($lines)->pluck('account_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();
        $accountsById = !empty($lineAccountIds)
            ? Account::withoutGlobalScopes()->whereIn('id', $lineAccountIds)->get()->keyBy('id')
            : collect();

        foreach ($lines as $index => $line) {
            $debit = floatval($line['debit'] ?? 0);
            $credit = floatval($line['credit'] ?? 0);

            if ($debit == 0 && $credit == 0) {
                return ___('Line') . ' ' . ($index + 1) . ': ' . ___('Debit and Credit cannot both be zero.');
            }

            if ($debit > 0 && $credit > 0) {
                return ___('Line') . ' ' . ($index + 1) . ': ' . ___('A line cannot have both Debit and Credit.');
            }

            $accId = (int) ($line['account_id'] ?? 0);
            $acc = $accountsById->get($accId);
            $isControl = in_array($accId, $controlAccountIds, true)
                || ($acc && in_array((string) $acc->code, ['1103', '2101'], true));

            if ($isControl) {
                $code = $acc ? $acc->code : (string) $accId;
                return ___('Line') . ' ' . ($index + 1) . ': ' . ___('Manual posting to AR/AP control accounts is not allowed:') . " ({$code}). " . ___('Use invoices, returns, or vouchers to keep subledgers reconciled.');
            }
        }

        return null;
    }

    /**
     * Reverse a manual journal entry (preserves GL immutability instead of hard deletion).
     */
    public function deleteManualEntry(JournalEntry $entry): void
    {
        if ($entry->type !== 'manual') {
            throw new \Exception(___('Only manual journal entries can be reversed.'));
        }

        app(PeriodLockService::class)->assertOpen($entry->date);

        $reversalRef = 'REV-' . ($entry->reference_no ?: ('JE-' . $entry->id));
        if (JournalEntry::where('tenant_id', $entry->tenant_id)->where('reference_no', $reversalRef)->exists()) {
            throw new \Exception(___('This journal entry has already been reversed.'));
        }

        $entry->loadMissing('items');

        $items = $entry->items->map(fn ($item) => [
            'account_id' => $item->account_id,
            'debit' => (float) $item->credit,
            'credit' => (float) $item->debit,
            'cost_center_id' => $item->cost_center_id,
            'description' => ___('Reversal of') . ' ' . ($item->description ?: $entry->reference_no),
        ])->all();

        if (empty($items)) {
            throw new \Exception(___('Cannot reverse an empty journal entry.'));
        }

        $this->createEntry(
            now()->format('Y-m-d'),
            ___('Reversal') . ': ' . $entry->description,
            $items,
            $reversalRef,
            'manual'
        );
    }

    /**
     * Create reversing auto journal entries for all entries matching reference number(s).
     *
     * @param  string|array  $referenceNos
     */
    public function reverseEntriesByReference(string|array $referenceNos, $date, ?string $reason = null): void
    {
        $references = collect((array) $referenceNos)->filter()->unique()->values();

        if ($references->isEmpty()) {
            return;
        }

        $entries = JournalEntry::with('items')
            ->whereIn('reference_no', $references->all())
            ->where('type', 'auto')
            ->get();

        foreach ($entries as $entry) {
            $items = $entry->items->map(fn ($item) => [
                'account_id' => $item->account_id,
                'debit' => (float) $item->credit,
                'credit' => (float) $item->debit,
                'cost_center_id' => $item->cost_center_id,
                'description' => ($reason ?: ___('Reversal of')) . ' ' . ($item->description ?: $entry->reference_no),
            ])->all();

            if (empty($items)) {
                continue;
            }

            $this->createEntry(
                $date,
                ($reason ?: ___('Reversal')) . ': ' . $entry->description,
                $items,
                'REV-' . $entry->reference_no,
                'auto'
            );
        }
    }

    /**
     * Helper to find account by code for current tenant.
     * Cached for performance.
     */
    public function getAccountByCode($code)
    {
        $tenantId = TenantContext::optional();
        if (!$tenantId) {
            return null;
        }
        $cacheKey = "account_{$tenantId}_{$code}";

        $account = cache()->remember($cacheKey, 3600, function () use ($tenantId, $code) {
            return Account::where('tenant_id', $tenantId)->where('code', $code)->first();
        });

        if (!$account) {
            cache()->forget($cacheKey);
        }

        return $account;
    }

    /**
     * Create an internal money transfer between two accounts.
     */
    public function createTransfer($date, $fromAccountId, $toAccountId, $amount, $notes = null, $transferNo = null)
    {
        $description = ___('Internal Transfer') . ($transferNo ? " #$transferNo" : '');

        $items = [
            [
                'account_id' => $fromAccountId,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description . ($notes ? ": $notes" : '')
            ],
            [
                'account_id' => $toAccountId,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description . ($notes ? ": $notes" : '')
            ]
        ];

        return $this->createEntry($date, $description, $items, $transferNo, 'auto');
    }

    /**
     * Generate Balance Sheet data for a specific date.
     * 
     * @param string $date The date to generate balance sheet for
     * @return array
     */
    public function getBalanceSheet($date = null)
    {
        $date = $date ?? now()->format('Y-m-d');
        $tenantId = TenantContext::optional();
        if (!$tenantId) {
            return [
                'date' => $date,
                'assets' => [],
                'liabilities' => [],
                'equity' => [],
                'total_assets' => 0,
                'total_liabilities' => 0,
                'total_equity' => 0,
                'liabilities_plus_equity' => 0,
                'is_balanced' => true,
            ];
        }

        // Get all accounts for current tenant
        $accounts = Account::where('tenant_id', $tenantId)->get();

        // Calculate balances for each account
        $accountBalances = [];
        foreach ($accounts as $account) {
            $balance = $this->getAccountBalance($account->id, $date);
            if ($balance != 0) {
                $accountBalances[$account->code] = [
                    'account' => $account,
                    'balance' => $balance
                ];
            }
        }

        // Categorize accounts by type (with code-prefix fallback) and compute Current Period Net Income
        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalRevenue = 0.0;
        $totalExpenses = 0.0;

        foreach ($accountBalances as $code => $data) {
            $account = $data['account'];
            $balance = $data['balance'];
            $type = $account->type;
            $prefix = substr((string) $code, 0, 1);

            if ($type === 'asset' || (!$type && $prefix === '1')) {
                $assets[] = $data;
            } elseif ($type === 'liability' || (!$type && $prefix === '2')) {
                $liabilities[] = $data;
            } elseif ($type === 'equity' || (!$type && $prefix === '3')) {
                $equity[] = $data;
            } elseif ($type === 'revenue' || (!$type && $prefix === '4')) {
                $totalRevenue += $balance;
            } elseif (in_array($type, ['cogs', 'expense'], true) || (!$type && in_array($prefix, ['5', '6'], true))) {
                $totalExpenses += $balance;
            }
        }

        // Include Current Period / Open Period Net Income (Revenue - COGS & Expenses) in Equity so Balance Sheet balances
        $hasPeriods = \App\Models\FiscalPeriod::where('tenant_id', $tenantId)->exists();
        $netIncome = $totalRevenue - $totalExpenses;
        if (abs($netIncome) >= 0.001) {
            $netIncomeAccount = new Account([
                'code' => '3999',
                'name' => $hasPeriods
                    ? ['ar' => 'حركة الفترة المفتوحة الحالية', 'en' => 'Current Open Period Movement']
                    : ['ar' => 'صافي الربح (الخسارة) للفترة الحالية', 'en' => 'Current Period Net Income'],
                'type' => 'equity',
                'is_group' => false,
            ]);
            $equity[] = [
                'account' => $netIncomeAccount,
                'balance' => $netIncome,
            ];
        }

        // Calculate totals
        $totalAssets = collect($assets)->sum('balance');
        $totalLiabilities = collect($liabilities)->sum('balance');
        $totalEquity = collect($equity)->sum('balance');

        return [
            'date' => $date,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'net_income' => $netIncome,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'liabilities_plus_equity' => $totalLiabilities + $totalEquity,
            'is_balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01
        ];
    }

    /**
     * Generate Profit & Loss summary for a date range or fiscal period (excluding closing entries).
     */
    public function getProfitAndLoss(?string $fromDate = null, ?string $toDate = null, ?\App\Models\FiscalPeriod $period = null): array
    {
        $tenantId = TenantContext::optional();
        if ($period) {
            $fromDate = $period->starts_on->format('Y-m-d');
            $toDate = $period->ends_on->format('Y-m-d');
        } else {
            $fromDate = $fromDate ?? date('Y-m-01');
            $toDate = $toDate ?? date('Y-m-d');
        }

        $closingEntryIds = $tenantId
            ? \App\Models\FiscalPeriod::where('tenant_id', $tenantId)
                ->whereNotNull('closing_entry_id')
                ->pluck('closing_entry_id')
                ->all()
            : [];

        $constraint = function ($q) use ($fromDate, $toDate, $closingEntryIds) {
            $q->whereHas('entry', function ($e) use ($fromDate, $toDate, $closingEntryIds) {
                $e->whereBetween('date', [$fromDate, $toDate]);
                if (!empty($closingEntryIds)) {
                    $e->whereNotIn('id', $closingEntryIds);
                }
            });
        };

        $accounts = Account::select('id', 'code', 'name', 'type')
            ->withSum(['journalItems as total_debit' => $constraint], 'debit')
            ->withSum(['journalItems as total_credit' => $constraint], 'credit')
            ->whereIn('type', ['revenue', 'expense', 'cogs'])
            ->where('is_group', false)
            ->get();

        $revenues = $accounts->where('type', 'revenue');
        $cogs = $accounts->where('type', 'cogs');
        $expenses = $accounts->where('type', 'expense');

        $totalRevenue = $revenues->sum(fn ($a) => (float) ($a->total_credit ?? 0) - (float) ($a->total_debit ?? 0));
        $totalCogs = $cogs->sum(fn ($a) => (float) ($a->total_debit ?? 0) - (float) ($a->total_credit ?? 0));
        $totalExpenses = $expenses->sum(fn ($a) => (float) ($a->total_debit ?? 0) - (float) ($a->total_credit ?? 0));

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'period' => $period,
            'revenues' => $revenues,
            'cogs' => $cogs,
            'expenses' => $expenses,
            'total_revenue' => round($totalRevenue, 3),
            'total_cogs' => round($totalCogs, 3),
            'total_expenses' => round($totalExpenses, 3),
            'net_income' => round($totalRevenue - $totalCogs - $totalExpenses, 3),
        ];
    }

    /**
     * Get account balance up to a specific date.
     * 
     * @param int $accountId
     * @param string $date
     * @return float
     */
    public function getAccountBalance($accountId, $date, ?int $tenantId = null)
    {
        $tenantId = $tenantId ?? TenantContext::optional();
        if (!$tenantId) {
            return 0;
        }

        $totalDebit = JournalItem::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($query) use ($tenantId, $date) {
                $query->where('tenant_id', $tenantId)
                    ->where('date', '<=', $date);
            })
            ->sum('debit');

        $totalCredit = JournalItem::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($query) use ($tenantId, $date) {
                $query->where('tenant_id', $tenantId)
                    ->where('date', '<=', $date);
            })
            ->sum('credit');

        // Debit-normal: asset, cogs, expense (or 1xxx, 5xxx, 6xxx)
        // Credit-normal: liability, equity, revenue (or 2xxx, 3xxx, 4xxx)
        $account = Account::withoutGlobalScopes()->find($accountId);
        if (!$account) {
            return 0;
        }

        $prefix = substr((string) $account->code, 0, 1);
        $isDebitNormal = in_array($account->type, ['asset', 'cogs', 'expense'], true)
            || (!$account->type && in_array($prefix, ['1', '5', '6'], true));

        return $isDebitNormal ? ($totalDebit - $totalCredit) : ($totalCredit - $totalDebit);
    }

    /**
     * Generate Cash Flow Statement data for a specific period.
     * 
     * @param string $fromDate
     * @param string $toDate
     * @return array
     */
    public function getCashFlowStatement($fromDate = null, $toDate = null)
    {
        $fromDate = $fromDate ?? date('Y-m-01');
        $toDate = $toDate ?? date('Y-m-d');
        $tenantId = TenantContext::optional();
        if (!$tenantId) {
            return [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'operating' => [],
                'investing' => [],
                'financing' => [],
                'total_operating' => 0,
                'total_investing' => 0,
                'total_financing' => 0,
                'net_cash_flow' => 0,
                'beginning_cash' => 0,
                'ending_cash' => 0,
            ];
        }

        // Cash accounts (1101 - Cash, 1102 - Bank)
        $cashAccountIds = Account::where('tenant_id', $tenantId)
            ->whereIn('code', ['1101', '1102'])
            ->pluck('id')
            ->toArray();

        // Get all journal items for cash accounts in the period
        $cashFlows = JournalItem::with(['entry', 'account'])
            ->whereIn('account_id', $cashAccountIds)
            ->whereHas('entry', function ($query) use ($tenantId, $fromDate, $toDate) {
                $query->where('tenant_id', $tenantId)
                    ->whereBetween('date', [$fromDate, $toDate]);
            })
            ->get();

        // Categorize cash flows
        $operating = [];
        $investing = [];
        $financing = [];

        foreach ($cashFlows as $item) {
            $category = $this->categorizeCashFlow($item);
            $amount = $item->debit - $item->credit; // Positive for inflow, negative for outflow

            if ($category == 'operating') {
                $operating[] = [
                    'description' => $item->description,
                    'amount' => $amount,
                    'date' => $item->entry->date,
                    'reference' => $item->entry->reference_no
                ];
            } elseif ($category == 'investing') {
                $investing[] = [
                    'description' => $item->description,
                    'amount' => $amount,
                    'date' => $item->entry->date,
                    'reference' => $item->entry->reference_no
                ];
            } elseif ($category == 'financing') {
                $financing[] = [
                    'description' => $item->description,
                    'amount' => $amount,
                    'date' => $item->entry->date,
                    'reference' => $item->entry->reference_no
                ];
            }
        }

        // Calculate totals
        $totalOperating = collect($operating)->sum('amount');
        $totalInvesting = collect($investing)->sum('amount');
        $totalFinancing = collect($financing)->sum('amount');
        $netCashFlow = $totalOperating + $totalInvesting + $totalFinancing;

        // Get beginning cash balance
        $beginningCash = $this->getBeginningCashBalance($cashAccountIds, $fromDate, $tenantId);
        $endingCash = $beginningCash + $netCashFlow;

        // Indirect Method Operating Cash Flow Reconciliation (Net Income -> Working Capital & Non-Cash -> Operating Cash)
        $pl = $this->getProfitAndLoss($fromDate, $toDate);
        $netIncome = (float) ($pl['net_income'] ?? 0);

        $closingEntryIds = \App\Models\FiscalPeriod::where('tenant_id', $tenantId)
            ->whereNotNull('closing_entry_id')
            ->pluck('closing_entry_id')
            ->all();

        $workingCapitalAccounts = Account::where('tenant_id', $tenantId)
            ->where('is_group', false)
            ->where(function ($q) {
                $q->where(function ($a) {
                    $a->where('type', 'asset')
                        ->where('code', 'like', '11%')
                        ->whereNotIn('code', ['1101', '1102']);
                })->orWhere(function ($l) {
                    $l->where('type', 'liability')
                        ->where('code', 'like', '21%');
                })->orWhere('code', '1201');
            })
            ->orderBy('code')
            ->get();

        $indirectAdjustments = [];
        $indirectAdjustmentsTotal = 0.0;

        foreach ($workingCapitalAccounts as $acc) {
            $sums = JournalItem::where('account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($tenantId, $fromDate, $toDate, $closingEntryIds) {
                    $q->where('tenant_id', $tenantId)
                        ->whereBetween('date', [$fromDate, $toDate]);
                    if (!empty($closingEntryIds)) {
                        $q->whereNotIn('id', $closingEntryIds);
                    }
                })
                ->selectRaw('COALESCE(SUM(debit), 0) as d, COALESCE(SUM(credit), 0) as c')
                ->first();

            $debit = (float) ($sums->d ?? 0);
            $credit = (float) ($sums->c ?? 0);

            // Non-cash asset increase (debit > credit) reduces cash; liability/accum-depr increase (credit > debit) increases cash
            $cashImpact = round($credit - $debit, 3);
            if (abs($cashImpact) < 0.001) {
                continue;
            }

            $indirectAdjustments[] = [
                'code' => $acc->code,
                'name' => $acc->name,
                'amount' => $cashImpact,
            ];
            $indirectAdjustmentsTotal += $cashImpact;
        }

        // Also include non-cash Investing & Financing balance-sheet movements (e.g. equity-settled expense Dr 6300 / Cr 3100,
        // or non-cash asset disposal gain/loss) so Indirect Operating Cash always reconciles to Direct Operating Cash.
        $nonCurrentAccounts = Account::where('tenant_id', $tenantId)
            ->where('is_group', false)
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->whereNotIn('code', ['1101', '1102', '1201'])
            ->whereNotIn('id', $workingCapitalAccounts->pluck('id')->all())
            ->orderBy('code')
            ->get();

        $nonCurrentNet = 0.0;
        $nonCashEntryIdsWithCash = JournalItem::whereIn('account_id', $cashAccountIds)
            ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenantId)->whereBetween('date', [$fromDate, $toDate]))
            ->pluck('journal_entry_id')
            ->unique()
            ->all();

        foreach ($nonCurrentAccounts as $acc) {
            // Sum all movements on this account on non-cash, non-closing entries
            $nonCashSums = JournalItem::where('account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($tenantId, $fromDate, $toDate, $closingEntryIds, $nonCashEntryIdsWithCash) {
                    $q->where('tenant_id', $tenantId)
                        ->whereBetween('date', [$fromDate, $toDate]);
                    if (!empty($closingEntryIds)) {
                        $q->whereNotIn('id', $closingEntryIds);
                    }
                    if (!empty($nonCashEntryIdsWithCash)) {
                        $q->whereNotIn('id', $nonCashEntryIdsWithCash);
                    }
                })
                ->selectRaw('COALESCE(SUM(debit), 0) as d, COALESCE(SUM(credit), 0) as c')
                ->first();

            $ncImpact = round((float) ($nonCashSums->c ?? 0) - (float) ($nonCashSums->d ?? 0), 3);
            if (abs($ncImpact) >= 0.001) {
                $indirectAdjustments[] = [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'amount' => $ncImpact,
                ];
                $indirectAdjustmentsTotal += $ncImpact;
                $nonCurrentNet += $ncImpact;
            }
        }

        // Compute true reconciled operating cash flow without any synthetic plug row.
        $indirectOperatingCash = round($netIncome + $indirectAdjustmentsTotal, 3);
        $unreconciled = round($totalOperating - $indirectOperatingCash, 3);
        $reconciled = abs($unreconciled) < 0.001;

        if (!$reconciled) {
            \Illuminate\Support\Facades\Log::warning('Cash flow direct vs indirect reconciliation mismatch', [
                'tenant_id' => $tenantId,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'direct_operating' => round($totalOperating, 3),
                'indirect_operating' => $indirectOperatingCash,
                'unreconciled' => $unreconciled,
            ]);
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'operating' => $operating,
            'investing' => $investing,
            'financing' => $financing,
            'total_operating' => $totalOperating,
            'total_investing' => $totalInvesting,
            'total_financing' => $totalFinancing,
            'net_cash_flow' => $netCashFlow,
            'beginning_cash' => $beginningCash,
            'ending_cash' => $endingCash,
            'indirect' => [
                'net_income' => $netIncome,
                'adjustments' => $indirectAdjustments,
                'total_adjustments' => round($indirectAdjustmentsTotal, 3),
                'reconciled_operating' => $indirectOperatingCash,
                'unreconciled' => $unreconciled,
                'reconciled' => $reconciled,
            ],
        ];
    }

    /**
     * Categorize a cash flow transaction strictly by the counterpart account type/code
     * on the same journal entry (never by free-text description wording).
     */
    private function categorizeCashFlow($journalItem)
    {
        $counterparts = JournalItem::with('account')
            ->where('journal_entry_id', $journalItem->journal_entry_id)
            ->where('id', '!=', $journalItem->id)
            ->get();

        foreach ($counterparts as $other) {
            $acc = $other->account;
            if (!$acc) {
                continue;
            }
            $code = (string) $acc->code;
            // Fixed assets / non-current investments (12xx) -> Investing
            if ($acc->type === 'asset' && str_starts_with($code, '12')) {
                return 'investing';
            }
        }

        foreach ($counterparts as $other) {
            $acc = $other->account;
            if (!$acc) {
                continue;
            }
            $code = (string) $acc->code;
            // Equity (3xxx) or non-current loans (22xx) -> Financing
            if ($acc->type === 'equity' || str_starts_with($code, '3') || ($acc->type === 'liability' && str_starts_with($code, '22'))) {
                return 'financing';
            }
        }

        return 'operating';
    }

    /**
     * Get beginning cash balance before the period.
     */
    private function getBeginningCashBalance($cashAccountIds, $fromDate, $tenantId)
    {
        $totalDebit = JournalItem::whereIn('account_id', $cashAccountIds)
            ->whereHas('entry', function ($query) use ($tenantId, $fromDate) {
                $query->where('tenant_id', $tenantId)
                    ->where('date', '<', $fromDate);
            })
            ->sum('debit');

        $totalCredit = JournalItem::whereIn('account_id', $cashAccountIds)
            ->whereHas('entry', function ($query) use ($tenantId, $fromDate) {
                $query->where('tenant_id', $tenantId)
                    ->where('date', '<', $fromDate);
            })
            ->sum('credit');

        return $totalDebit - $totalCredit;
    }
}
