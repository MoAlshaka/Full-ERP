<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AccountingService
{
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
            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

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
     * Helper to find account by code for current tenant.
     */
    public function getAccountByCode($code)
    {
        return Account::where('code', $code)->first();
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
        $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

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

        // Categorize accounts
        $assets = [];
        $liabilities = [];
        $equity = [];

        foreach ($accountBalances as $code => $data) {
            $account = $data['account'];
            $balance = $data['balance'];

            // Assets: Accounts starting with 1 (1000-1999)
            if (substr($code, 0, 1) == '1') {
                $assets[] = $data;
            }
            // Liabilities: Accounts starting with 2 (2000-2999)
            elseif (substr($code, 0, 1) == '2') {
                $liabilities[] = $data;
            }
            // Equity: Accounts starting with 3 (3000-3999)
            elseif (substr($code, 0, 1) == '3') {
                $equity[] = $data;
            }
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
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'liabilities_plus_equity' => $totalLiabilities + $totalEquity,
            'is_balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01
        ];
    }

    /**
     * Get account balance up to a specific date.
     * 
     * @param int $accountId
     * @param string $date
     * @return float
     */
    private function getAccountBalance($accountId, $date)
    {
        $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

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

        // For asset accounts (1xxx): debit increases balance
        // For liability/equity accounts (2xxx, 3xxx): credit increases balance
        $account = Account::find($accountId);
        $accountType = substr($account->code, 0, 1);

        if ($accountType == '1') {
            return $totalDebit - $totalCredit;
        } else {
            return $totalCredit - $totalDebit;
        }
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
        $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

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
            'ending_cash' => $endingCash
        ];
    }

    /**
     * Categorize a cash flow transaction.
     */
    private function categorizeCashFlow($journalItem)
    {
        $description = strtolower($journalItem->description);
        $accountCode = $journalItem->account->code;

        // Operating activities: Sales, purchases, expenses, payments from customers, payments to suppliers
        if (
            str_contains($description, 'sale') || str_contains($description, 'invoice') ||
            str_contains($description, 'purchase') || str_contains($description, 'expense') ||
            str_contains($description, 'customer') || str_contains($description, 'supplier') ||
            str_contains($description, 'receipt') || str_contains($description, 'payment')
        ) {
            return 'operating';
        }

        // Investing activities: Purchase/sale of fixed assets, investments
        if (
            str_contains($description, 'fixed asset') || str_contains($description, 'investment') ||
            str_contains($description, 'equipment') || str_contains($description, 'property')
        ) {
            return 'investing';
        }

        // Financing activities: Loans, equity, dividends
        if (
            str_contains($description, 'loan') || str_contains($description, 'equity') ||
            str_contains($description, 'dividend') || str_contains($description, 'capital')
        ) {
            return 'financing';
        }

        // Default to operating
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
