<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalItem;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            new Middleware('permission:view coa', only: ['coa']),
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
            ->with('children.children')
            ->orderBy('code')
            ->get();

        return view('tenant.accounting.coa', compact('accounts'));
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
    public function trialBalance()
    {
        $accounts = Account::select('id', 'code', 'name', 'type')
            ->withSum('journalItems as total_debit', 'debit')
            ->withSum('journalItems as total_credit', 'credit')
            ->where('is_group', false)
            ->orderBy('code')
            ->get();

        return view('tenant.accounting.trial_balance', compact('accounts'));
    }

    /**
     * Display the Profit & Loss report (Income Statement).
     */
    public function profitAndLoss(Request $request)
    {
        $fromDate = $request->get('from_date', date('Y-m-01'));
        $toDate = $request->get('to_date', date('Y-m-d'));

        $accounts = Account::select('id', 'code', 'name', 'type')
            ->withSum(['journalItems as total_debit' => function ($q) use ($fromDate, $toDate) {
                $q->whereHas('entry', fn($e) => $e->whereBetween('date', [$fromDate, $toDate]));
            }], 'debit')
            ->withSum(['journalItems as total_credit' => function ($q) use ($fromDate, $toDate) {
                $q->whereHas('entry', fn($e) => $e->whereBetween('date', [$fromDate, $toDate]));
            }], 'credit')
            ->whereIn('type', ['revenue', 'expense', 'cogs'])
            ->where('is_group', false)
            ->get();

        $revenues = $accounts->where('type', 'revenue');
        $cogs = $accounts->where('type', 'cogs');
        $expenses = $accounts->where('type', 'expense');

        return view('tenant.accounting.profit_loss', compact('revenues', 'cogs', 'expenses', 'fromDate', 'toDate'));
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
}
