<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InvoiceAllocation;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Voucher;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for Accounts Receivable (1103) subledger balances:
 * powers Customer Statement, AR Aging Report, and ar:reconcile so all three
 * always agree with each other and with GL control account 1103.
 */
class ArSubledgerService
{
    public function __construct(
        protected AccountResolver $accountResolver
    ) {}

    /**
     * Resolve the AR control account ID (1103) for a tenant, or null if COA is not seeded.
     */
    protected function resolveArAccountId(int $tenantId): ?int
    {
        try {
            return (int) $this->accountResolver->ar(null, null, $tenantId)->id;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Load a map of reference_no => [debit => float, credit => float] on GL AR (1103)
     * for the given tenant and reference numbers.
     *
     * @param array<int, string> $references
     * @return array<string, array{debit: float, credit: float}>
     */
    protected function loadGlArByReference(int $tenantId, ?int $arAccountId, array $references): array
    {
        if (!$arAccountId || empty($references)) {
            return [];
        }

        $rows = DB::table('journal_entries as je')
            ->join('journal_items as ji', 'ji.journal_entry_id', '=', 'je.id')
            ->where('je.tenant_id', $tenantId)
            ->where('ji.account_id', $arAccountId)
            ->whereIn('je.reference_no', array_values(array_unique($references)))
            ->groupBy('je.reference_no')
            ->selectRaw('je.reference_no, COALESCE(SUM(ji.debit), 0) as d, COALESCE(SUM(ji.credit), 0) as c')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row->reference_no] = [
                'debit' => (float) $row->d,
                'credit' => (float) $row->c,
            ];
        }

        return $map;
    }

    /**
     * Build the normalized AR ledger dataset for a tenant (optionally filtered to one customer)
     * up to $asOfDate. Both Customer Statement and AR Aging read exclusively from this method.
     */
    public function buildSubledger(int $tenantId, string $asOfDate, ?int $customerId = null): array
    {
        $arAccountId = $this->resolveArAccountId($tenantId);

        $invQuery = SalesInvoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereNotNull('customer_id')
            ->whereDate('date', '<=', $asOfDate);

        $retQuery = SalesReturn::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereNotNull('customer_id')
            ->whereDate('date', '<=', $asOfDate);

        $vouQuery = Voucher::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('customer_id')
            ->whereDate('date', '<=', $asOfDate);

        if ($customerId !== null) {
            $invQuery->where('customer_id', $customerId);
            $retQuery->where('customer_id', $customerId);
            $vouQuery->where('customer_id', $customerId);
        }

        $invoices = $invQuery->orderBy('date')->orderBy('id')->get();
        $returns = $retQuery->orderBy('date')->orderBy('id')->get();
        $vouchers = $vouQuery->orderBy('date')->orderBy('id')->get();

        // Load invoice_allocations for these sales invoices up to asOfDate
        $invoiceIds = $invoices->pluck('id')->all();
        $allocsByInvoice = [];
        $allocsByVoucher = [];
        $allocsByReturn = [];

        if (!empty($invoiceIds)) {
            $allocs = InvoiceAllocation::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('invoice_type', 'sales')
                ->whereIn('invoice_id', $invoiceIds)
                ->whereDate('allocated_at', '<=', $asOfDate)
                ->get();

            foreach ($allocs as $a) {
                $iid = (int) $a->invoice_id;
                $amt = (float) $a->amount;
                $src = (string) $a->source_type;
                $sid = (int) $a->source_id;

                if (!isset($allocsByInvoice[$iid])) {
                    $allocsByInvoice[$iid] = ['invoice_cash_payment' => 0.0, 'receipt_voucher' => 0.0, 'credit_note' => 0.0, 'any' => false];
                }
                $allocsByInvoice[$iid]['any'] = true;
                $allocsByInvoice[$iid][$src] = ($allocsByInvoice[$iid][$src] ?? 0.0) + $amt;

                if ($src === 'receipt_voucher') {
                    $allocsByVoucher[$sid] = ($allocsByVoucher[$sid] ?? 0.0) + $amt;
                } elseif ($src === 'credit_note') {
                    $allocsByReturn[$sid] = ($allocsByReturn[$sid] ?? 0.0) + $amt;
                }
            }
        }

        // Load GL 1103 postings by reference_no for legacy invoices (without allocations) & returns (to separate cash refund vs AR credit)
        $legacyInvoiceRefs = [];
        foreach ($invoices as $inv) {
            if (empty($allocsByInvoice[$inv->id]['any']) && $inv->invoice_no) {
                $legacyInvoiceRefs[] = (string) $inv->invoice_no;
            }
        }
        $returnRefs = $returns->pluck('return_no')->filter()->map(fn ($r) => (string) $r)->all();
        $glByRef = $this->loadGlArByReference($tenantId, $arAccountId, array_merge($legacyInvoiceRefs, $returnRefs));

        // Group normalized items by customer_id
        $byCustomer = [];
        $initCustomer = function (int $cid) use (&$byCustomer) {
            if (!isset($byCustomer[$cid])) {
                $byCustomer[$cid] = [
                    'invoices' => [],
                    'returns' => [],
                    'vouchers' => [],
                ];
            }
        };

        foreach ($invoices as $inv) {
            $cid = (int) $inv->customer_id;
            $initCustomer($cid);

            $alloc = $allocsByInvoice[$inv->id] ?? null;
            if ($alloc && $alloc['any']) {
                $initialPaid = round((float) $alloc['invoice_cash_payment'], 3);
                $voucherAllocated = round((float) $alloc['receipt_voucher'], 3);
                $returnAllocated = round((float) $alloc['credit_note'], 3);
            } else {
                // Legacy invoice (created before invoice_allocations): determine invoice-time cash payment from GL 1103
                $ref = (string) ($inv->invoice_no ?? '');
                if ($ref !== '' && isset($glByRef[$ref])) {
                    $glDebit = (float) $glByRef[$ref]['debit'];
                    $initialPaid = max(0.0, round((float) $inv->total_amount - $glDebit, 3));
                } elseif ($arAccountId && $ref !== '' && JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('reference_no', $ref)->exists()) {
                    // Journal entry exists for this invoice and posted 0 to 1103 -> 100% cash/bank invoice
                    $initialPaid = round((float) $inv->total_amount, 3);
                } else {
                    $initialPaid = min(max(0.0, (float) $inv->paid_amount), (float) $inv->total_amount);
                }
                $voucherAllocated = 0.0;
                $returnAllocated = 0.0;
            }

            $openAmount = max(0.0, round((float) $inv->total_amount - $initialPaid - $voucherAllocated - $returnAllocated, 3));

            $byCustomer[$cid]['invoices'][] = [
                'model' => $inv,
                'id' => (int) $inv->id,
                'date' => $inv->date instanceof \Carbon\CarbonInterface ? $inv->date->format('Y-m-d') : substr((string) $inv->date, 0, 10),
                'reference' => (string) $inv->invoice_no,
                'total_amount' => round((float) $inv->total_amount, 3),
                'initial_paid' => $initialPaid,
                'voucher_allocated' => $voucherAllocated,
                'return_allocated' => $returnAllocated,
                'open_amount' => $openAmount,
            ];
        }

        foreach ($returns as $ret) {
            $cid = (int) $ret->customer_id;
            $initCustomer($cid);

            $ref = (string) ($ret->return_no ?? '');
            // Determine the AR portion of the return (excludes cash-refunded returns that never touched 1103)
            if ($ref !== '' && isset($glByRef[$ref])) {
                $arCredit = round((float) $glByRef[$ref]['credit'], 3);
            } elseif ($arAccountId && $ref !== '' && JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('reference_no', $ref)->exists()) {
                // Return GL exists and did not touch 1103 -> pure cash/bank refund
                $arCredit = 0.0;
            } else {
                $arCredit = round((float) $ret->total_amount, 3);
            }

            $allocated = round((float) ($allocsByReturn[$ret->id] ?? 0.0), 3);
            $unallocated = max(0.0, round($arCredit - $allocated, 3));

            $byCustomer[$cid]['returns'][] = [
                'model' => $ret,
                'id' => (int) $ret->id,
                'date' => $ret->date instanceof \Carbon\CarbonInterface ? $ret->date->format('Y-m-d') : substr((string) $ret->date, 0, 10),
                'reference' => (string) ($ret->credit_note_no ?: $ret->return_no),
                'ar_credit' => $arCredit,
                'allocated' => $allocated,
                'unallocated' => $unallocated,
            ];
        }

        foreach ($vouchers as $v) {
            $cid = (int) $v->customer_id;
            $initCustomer($cid);

            $amount = round((float) $v->amount, 3);
            $allocated = $v->type === 'receipt' ? round((float) ($allocsByVoucher[$v->id] ?? 0.0), 3) : 0.0;
            $unapplied = $v->type === 'receipt' ? max(0.0, round($amount - $allocated, 3)) : 0.0;

            $byCustomer[$cid]['vouchers'][] = [
                'model' => $v,
                'id' => (int) $v->id,
                'date' => $v->date instanceof \Carbon\CarbonInterface ? $v->date->format('Y-m-d') : substr((string) $v->date, 0, 10),
                'type' => (string) $v->type,
                'reference' => (string) $v->voucher_no,
                'amount' => $amount,
                'allocated' => $allocated,
                'unapplied' => $unapplied,
            ];
        }

        return $byCustomer;
    }

    /**
     * Build a customer's statement for [$fromDate, $toDate] from the unified AR subledger.
     */
    public function getCustomerStatement(int $tenantId, int $customerId, string $fromDate, string $toDate): array
    {
        $sub = $this->buildSubledger($tenantId, $toDate, $customerId);
        $data = $sub[$customerId] ?? ['invoices' => [], 'returns' => [], 'vouchers' => []];

        $openingBalance = 0.0;
        $rows = [];
        $unappliedReceiptsTotal = 0.0;

        foreach ($data['invoices'] as $inv) {
            if ($inv['date'] < $fromDate) {
                $openingBalance += ($inv['total_amount'] - $inv['initial_paid']);
            } else {
                $rows[] = [
                    'date' => $inv['date'],
                    'type' => 'invoice',
                    'reference' => $inv['reference'],
                    'description' => ___('Sales Invoice'),
                    'debit' => $inv['total_amount'],
                    'credit' => 0.0,
                    'id' => $inv['id'],
                    'is_unapplied' => false,
                ];
                if ($inv['initial_paid'] > 0.0001) {
                    $rows[] = [
                        'date' => $inv['date'],
                        'type' => 'invoice_payment',
                        'reference' => $inv['reference'],
                        'description' => ___('Invoice Cash/Bank Payment'),
                        'debit' => 0.0,
                        'credit' => $inv['initial_paid'],
                        'id' => $inv['id'],
                        'is_unapplied' => false,
                    ];
                }
            }
        }

        foreach ($data['returns'] as $ret) {
            if ($ret['ar_credit'] <= 0.0001) {
                continue;
            }
            if ($ret['date'] < $fromDate) {
                $openingBalance -= $ret['ar_credit'];
            } else {
                $rows[] = [
                    'date' => $ret['date'],
                    'type' => 'return',
                    'reference' => $ret['reference'],
                    'description' => ___('Sales Return'),
                    'debit' => 0.0,
                    'credit' => $ret['ar_credit'],
                    'id' => $ret['id'],
                    'is_unapplied' => false,
                ];
            }
        }

        foreach ($data['vouchers'] as $v) {
            if ($v['type'] === 'receipt') {
                $unappliedReceiptsTotal += $v['unapplied'];
            }

            if ($v['date'] < $fromDate) {
                $openingBalance += ($v['type'] === 'payment' ? $v['amount'] : -$v['amount']);
            } else {
                $isUnapplied = $v['type'] === 'receipt' && $v['unapplied'] > 0.001;
                $desc = $v['type'] === 'receipt' ? ___('Receipt Voucher') : ___('Payment Voucher');
                if ($isUnapplied) {
                    $desc .= ' (' . ___('Unapplied') . ')';
                }

                $rows[] = [
                    'date' => $v['date'],
                    'type' => $v['type'],
                    'reference' => $v['reference'],
                    'description' => $desc,
                    'debit' => $v['type'] === 'payment' ? $v['amount'] : 0.0,
                    'credit' => $v['type'] === 'receipt' ? $v['amount'] : 0.0,
                    'id' => $v['id'],
                    'is_unapplied' => $isUnapplied,
                    'unapplied_amount' => $v['unapplied'],
                ];
            }
        }

        $typeOrder = ['invoice' => 1, 'invoice_payment' => 2, 'return' => 3, 'receipt' => 4, 'payment' => 5];
        $openingBalance = round($openingBalance, 3);

        $transactions = collect($rows)
            ->sortBy(fn ($t) => sprintf('%s-%d-%010d', $t['date'], $typeOrder[$t['type']] ?? 9, (int) ($t['id'] ?? 0)))
            ->values();

        $running = $openingBalance;
        $transactions = $transactions->map(function ($t) use (&$running) {
            $running = round($running + ($t['debit'] - $t['credit']), 3);
            $t['balance'] = $running;
            return $t;
        });

        return [
            'opening_balance' => $openingBalance,
            'transactions' => $transactions,
            'closing_balance' => round($running, 3),
            'unapplied_credit' => round($unappliedReceiptsTotal, 3),
        ];
    }

    /**
     * Build AR Aging summary as of $asOfDate from the exact same subledger as Customer Statement.
     */
    public function getAgingSummary(string $asOfDate, ?int $tenantId = null): array
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $asOf = Carbon::parse($asOfDate);

        $subledger = $this->buildSubledger($tenantId, $asOfDate);
        $customerIds = array_keys($subledger);

        if (empty($customerIds)) {
            return [
                'aging' => collect(),
                'grandTotals' => [
                    'current' => 0.0,
                    'days_1_30' => 0.0,
                    'days_31_60' => 0.0,
                    'days_61_90' => 0.0,
                    'over_90' => 0.0,
                    'unapplied_credit' => 0.0,
                    'total' => 0.0,
                ],
            ];
        }

        $customers = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $customerIds)
            ->get()
            ->keyBy('id');

        $rows = collect();

        foreach ($subledger as $cid => $data) {
            $customer = $customers->get($cid);
            if (!$customer) {
                continue;
            }

            $buckets = ['current' => 0.0, 'days_1_30' => 0.0, 'days_31_60' => 0.0, 'days_61_90' => 0.0, 'over_90' => 0.0];
            $invoiceModels = collect();

            foreach ($data['invoices'] as $inv) {
                if ($inv['open_amount'] <= 0.0001) {
                    continue;
                }
                $invoiceModels->push($inv['model']);
                $daysPast = Carbon::parse($inv['date'])->diffInDays($asOf);
                $bucket = match (true) {
                    $daysPast <= 0 => 'current',
                    $daysPast <= 30 => 'days_1_30',
                    $daysPast <= 60 => 'days_31_60',
                    $daysPast <= 90 => 'days_61_90',
                    default => 'over_90',
                };
                $buckets[$bucket] = round($buckets[$bucket] + $inv['open_amount'], 3);
            }

            // Unallocated credit returns + unapplied receipt vouchers
            $unallocatedReturns = array_sum(array_column($data['returns'], 'unallocated'));
            $unappliedReceipts = array_sum(array_column($data['vouchers'], 'unapplied'));
            $paymentDebits = 0.0;
            foreach ($data['vouchers'] as $v) {
                if ($v['type'] === 'payment') {
                    $paymentDebits += $v['amount'];
                }
            }

            $netUnappliedCredit = round($unallocatedReturns + $unappliedReceipts, 3);

            // Apply unallocated credit returns against oldest buckets FIFO (keeps open invoices accurate)
            $remainingReturnCredit = round($unallocatedReturns, 3);
            foreach (['over_90', 'days_61_90', 'days_31_60', 'days_1_30', 'current'] as $bKey) {
                if ($remainingReturnCredit <= 0.0001) {
                    break;
                }
                $deduct = min($buckets[$bKey], $remainingReturnCredit);
                $buckets[$bKey] = round($buckets[$bKey] - $deduct, 3);
                $remainingReturnCredit = round($remainingReturnCredit - $deduct, 3);
            }

            // Apply unapplied receipts against oldest buckets FIFO for aging display, while ALSO exposing unapplied_credit explicitly
            $remainingReceiptCredit = round($unappliedReceipts, 3);
            foreach (['over_90', 'days_61_90', 'days_31_60', 'days_1_30', 'current'] as $bKey) {
                if ($remainingReceiptCredit <= 0.0001) {
                    break;
                }
                $deduct = min($buckets[$bKey], $remainingReceiptCredit);
                $buckets[$bKey] = round($buckets[$bKey] - $deduct, 3);
                $remainingReceiptCredit = round($remainingReceiptCredit - $deduct, 3);
            }

            if ($paymentDebits > 0.0001) {
                $buckets['current'] = round($buckets['current'] + $paymentDebits, 3);
            }

            // Customer total = open buckets minus any excess unapplied credit (negative balance if customer overpaid)
            $excessCredit = round($remainingReturnCredit + $remainingReceiptCredit, 3);
            $total = round(array_sum($buckets) - $excessCredit, 3);

            if (abs($total) < 0.001 && $netUnappliedCredit < 0.001) {
                continue;
            }

            $rows->push(array_merge($buckets, [
                'customer' => $customer,
                'unapplied_credit' => round($unappliedReceipts, 3),
                'total' => $total,
                'invoices' => $invoiceModels,
            ]));
        }

        $aging = $rows->sortByDesc('total')->values();

        $grandTotals = [
            'current' => round((float) $aging->sum('current'), 3),
            'days_1_30' => round((float) $aging->sum('days_1_30'), 3),
            'days_31_60' => round((float) $aging->sum('days_31_60'), 3),
            'days_61_90' => round((float) $aging->sum('days_61_90'), 3),
            'over_90' => round((float) $aging->sum('over_90'), 3),
            'unapplied_credit' => round((float) $aging->sum('unapplied_credit'), 3),
            'total' => round((float) $aging->sum('total'), 3),
        ];

        return compact('aging', 'grandTotals');
    }

    /**
     * Reconcile GL 1103 against AR Aging and the sum of Customer Statements for a tenant.
     */
    public function reconcile(int $tenantId, ?string $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? now()->format('Y-m-d');
        $arAccountId = $this->resolveArAccountId($tenantId);

        $glBalance = $arAccountId
            ? (float) JournalItem::where('account_id', $arAccountId)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenantId)->whereDate('date', '<=', $asOfDate))
                ->selectRaw('COALESCE(SUM(debit - credit), 0) as balance')
                ->value('balance')
            : 0.0;
        $glBalance = round($glBalance, 3);

        $agingReport = $this->getAgingSummary($asOfDate, $tenantId);
        $agingTotal = round((float) $agingReport['grandTotals']['total'], 3);

        $subledger = $this->buildSubledger($tenantId, $asOfDate);
        $statementTotal = 0.0;
        $customerDiscrepancies = [];

        $agingByCustomer = $agingReport['aging']->keyBy(fn ($r) => (int) $r['customer']->id);
        $customers = Customer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', array_keys($subledger))
            ->get()
            ->keyBy('id');

        foreach (array_keys($subledger) as $cid) {
            $stmt = $this->getCustomerStatement($tenantId, (int) $cid, '1900-01-01', $asOfDate);
            $stmtBal = round((float) $stmt['closing_balance'], 3);
            $statementTotal = round($statementTotal + $stmtBal, 3);

            $agingBal = round((float) ($agingByCustomer->get($cid)['total'] ?? 0.0), 3);
            if (abs($stmtBal - $agingBal) > 0.01) {
                $customerDiscrepancies[] = [
                    'customer_id' => (int) $cid,
                    'customer_name' => $customers->get($cid)?->name ?? ('#' . $cid),
                    'statement_balance' => $stmtBal,
                    'aging_balance' => $agingBal,
                    'diff' => round($stmtBal - $agingBal, 3),
                ];
            }
        }

        return [
            'as_of' => $asOfDate,
            'gl_balance' => $glBalance,
            'aging_total' => $agingTotal,
            'statement_total' => $statementTotal,
            'gl_vs_aging_diff' => round($glBalance - $agingTotal, 3),
            'aging_vs_statement_diff' => round($agingTotal - $statementTotal, 3),
            'unapplied_credit_total' => round((float) $agingReport['grandTotals']['unapplied_credit'], 3),
            'customer_discrepancies' => $customerDiscrepancies,
        ];
    }
}
