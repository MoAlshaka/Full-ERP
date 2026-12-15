<?php

namespace App\Services;

use App\Models\InvoiceAllocation;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Voucher;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for Accounts Payable (2101) subledger balances:
 * powers Supplier Statement, AP Aging Report, and ar:reconcile so all three
 * always agree with each other and with GL control account 2101.
 */
class ApSubledgerService
{
    public function __construct(
        protected AccountResolver $accountResolver
    ) {}

    protected function resolveApAccountId(int $tenantId): ?int
    {
        try {
            return (int) $this->accountResolver->ap(null, null, $tenantId)->id;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Load a map of reference_no => [debit => float, credit => float] on GL AP (2101).
     */
    protected function loadGlApByReference(int $tenantId, ?int $apAccountId, array $references): array
    {
        if (!$apAccountId || empty($references)) {
            return [];
        }

        $rows = DB::table('journal_entries as je')
            ->join('journal_items as ji', 'ji.journal_entry_id', '=', 'je.id')
            ->where('je.tenant_id', $tenantId)
            ->where('ji.account_id', $apAccountId)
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
     * Build the normalized AP ledger dataset for a tenant (optionally filtered to one supplier) up to $asOfDate.
     */
    public function buildSubledger(int $tenantId, string $asOfDate, ?int $supplierId = null): array
    {
        $apAccountId = $this->resolveApAccountId($tenantId);

        $invQuery = PurchaseInvoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereNotNull('supplier_id')
            ->whereDate('date', '<=', $asOfDate);

        $retQuery = PurchaseReturn::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereNotNull('supplier_id')
            ->whereDate('date', '<=', $asOfDate);

        $vouQuery = Voucher::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('supplier_id')
            ->whereDate('date', '<=', $asOfDate);

        if ($supplierId !== null) {
            $invQuery->where('supplier_id', $supplierId);
            $retQuery->where('supplier_id', $supplierId);
            $vouQuery->where('supplier_id', $supplierId);
        }

        $invoices = $invQuery->orderBy('date')->orderBy('id')->get();
        $returns = $retQuery->orderBy('date')->orderBy('id')->get();
        $vouchers = $vouQuery->orderBy('date')->orderBy('id')->get();

        $invoiceIds = $invoices->pluck('id')->all();
        $allocsByInvoice = [];
        $allocsByVoucher = [];
        $allocsByReturn = [];

        if (!empty($invoiceIds)) {
            $allocs = InvoiceAllocation::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('invoice_type', 'purchase')
                ->whereIn('invoice_id', $invoiceIds)
                ->whereDate('allocated_at', '<=', $asOfDate)
                ->get();

            foreach ($allocs as $a) {
                $iid = (int) $a->invoice_id;
                $amt = (float) $a->amount;
                $src = (string) $a->source_type;
                $sid = (int) $a->source_id;

                if (!isset($allocsByInvoice[$iid])) {
                    $allocsByInvoice[$iid] = ['invoice_cash_payment' => 0.0, 'payment_voucher' => 0.0, 'debit_note' => 0.0, 'any' => false];
                }
                $allocsByInvoice[$iid]['any'] = true;
                $allocsByInvoice[$iid][$src] = ($allocsByInvoice[$iid][$src] ?? 0.0) + $amt;

                if ($src === 'payment_voucher') {
                    $allocsByVoucher[$sid] = ($allocsByVoucher[$sid] ?? 0.0) + $amt;
                } elseif ($src === 'debit_note') {
                    $allocsByReturn[$sid] = ($allocsByReturn[$sid] ?? 0.0) + $amt;
                }
            }
        }

        $legacyInvoiceRefs = [];
        foreach ($invoices as $inv) {
            if (empty($allocsByInvoice[$inv->id]['any']) && $inv->reference_no) {
                $legacyInvoiceRefs[] = (string) $inv->reference_no;
            }
        }
        $returnRefs = $returns->pluck('return_no')->filter()->map(fn ($r) => (string) $r)->all();
        $glByRef = $this->loadGlApByReference($tenantId, $apAccountId, array_merge($legacyInvoiceRefs, $returnRefs));

        $bySupplier = [];
        $initSupplier = function (int $sid) use (&$bySupplier) {
            if (!isset($bySupplier[$sid])) {
                $bySupplier[$sid] = [
                    'invoices' => [],
                    'returns' => [],
                    'vouchers' => [],
                ];
            }
        };

        foreach ($invoices as $inv) {
            $sid = (int) $inv->supplier_id;
            $initSupplier($sid);

            $alloc = $allocsByInvoice[$inv->id] ?? null;
            if ($alloc && $alloc['any']) {
                $initialPaid = round((float) $alloc['invoice_cash_payment'], 3);
                $voucherAllocated = round((float) $alloc['payment_voucher'], 3);
                $returnAllocated = round((float) $alloc['debit_note'], 3);
            } else {
                $ref = (string) ($inv->reference_no ?? '');
                if ($ref !== '' && isset($glByRef[$ref])) {
                    $glCredit = (float) $glByRef[$ref]['credit'];
                    $initialPaid = max(0.0, round((float) $inv->total_amount - $glCredit, 3));
                } elseif ($apAccountId && $ref !== '' && JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('reference_no', $ref)->exists()) {
                    $initialPaid = round((float) $inv->total_amount, 3);
                } else {
                    $initialPaid = min(max(0.0, (float) $inv->paid_amount), (float) $inv->total_amount);
                }
                $voucherAllocated = 0.0;
                $returnAllocated = 0.0;
            }

            $openAmount = max(0.0, round((float) $inv->total_amount - $initialPaid - $voucherAllocated - $returnAllocated, 3));

            $bySupplier[$sid]['invoices'][] = [
                'model' => $inv,
                'id' => (int) $inv->id,
                'date' => $inv->date instanceof \Carbon\CarbonInterface ? $inv->date->format('Y-m-d') : substr((string) $inv->date, 0, 10),
                'reference' => (string) $inv->reference_no,
                'total_amount' => round((float) $inv->total_amount, 3),
                'initial_paid' => $initialPaid,
                'voucher_allocated' => $voucherAllocated,
                'return_allocated' => $returnAllocated,
                'open_amount' => $openAmount,
            ];
        }

        foreach ($returns as $ret) {
            $sid = (int) $ret->supplier_id;
            $initSupplier($sid);

            $ref = (string) ($ret->return_no ?? '');
            if ($ref !== '' && isset($glByRef[$ref])) {
                $apDebit = round((float) $glByRef[$ref]['debit'], 3);
            } elseif ($apAccountId && $ref !== '' && JournalEntry::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('reference_no', $ref)->exists()) {
                $apDebit = 0.0;
            } else {
                $apDebit = round((float) $ret->total_amount, 3);
            }

            $allocated = round((float) ($allocsByReturn[$ret->id] ?? 0.0), 3);
            $unallocated = max(0.0, round($apDebit - $allocated, 3));

            $bySupplier[$sid]['returns'][] = [
                'model' => $ret,
                'id' => (int) $ret->id,
                'date' => $ret->date instanceof \Carbon\CarbonInterface ? $ret->date->format('Y-m-d') : substr((string) $ret->date, 0, 10),
                'reference' => (string) $ret->return_no,
                'ap_debit' => $apDebit,
                'allocated' => $allocated,
                'unallocated' => $unallocated,
            ];
        }

        foreach ($vouchers as $v) {
            $sid = (int) $v->supplier_id;
            $initSupplier($sid);

            $amount = round((float) $v->amount, 3);
            $allocated = $v->type === 'payment' ? round((float) ($allocsByVoucher[$v->id] ?? 0.0), 3) : 0.0;
            $unapplied = $v->type === 'payment' ? max(0.0, round($amount - $allocated, 3)) : 0.0;

            $bySupplier[$sid]['vouchers'][] = [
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

        return $bySupplier;
    }

    /**
     * Build a supplier's statement for [$fromDate, $toDate] from the unified AP subledger.
     */
    public function getSupplierStatement(int $tenantId, int $supplierId, string $fromDate, string $toDate): array
    {
        $sub = $this->buildSubledger($tenantId, $toDate, $supplierId);
        $data = $sub[$supplierId] ?? ['invoices' => [], 'returns' => [], 'vouchers' => []];

        $openingBalance = 0.0;
        $rows = [];
        $unappliedPaymentsTotal = 0.0;

        foreach ($data['invoices'] as $inv) {
            if ($inv['date'] < $fromDate) {
                $openingBalance += ($inv['total_amount'] - $inv['initial_paid']);
            } else {
                $rows[] = [
                    'date' => $inv['date'],
                    'type' => 'invoice',
                    'reference' => $inv['reference'],
                    'description' => ___('Purchase Invoice'),
                    'debit' => $inv['total_amount'], // amount owed to supplier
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
            if ($ret['ap_debit'] <= 0.0001) {
                continue;
            }
            if ($ret['date'] < $fromDate) {
                $openingBalance -= $ret['ap_debit'];
            } else {
                $rows[] = [
                    'date' => $ret['date'],
                    'type' => 'return',
                    'reference' => $ret['reference'],
                    'description' => ___('Purchase Return'),
                    'debit' => 0.0,
                    'credit' => $ret['ap_debit'],
                    'id' => $ret['id'],
                    'is_unapplied' => false,
                ];
            }
        }

        foreach ($data['vouchers'] as $v) {
            if ($v['type'] === 'payment') {
                $unappliedPaymentsTotal += $v['unapplied'];
            }

            if ($v['date'] < $fromDate) {
                $openingBalance += ($v['type'] === 'receipt' ? $v['amount'] : -$v['amount']);
            } else {
                $isUnapplied = $v['type'] === 'payment' && $v['unapplied'] > 0.001;
                $desc = $v['type'] === 'payment' ? ___('Payment Voucher') : ___('Receipt Voucher');
                if ($isUnapplied) {
                    $desc .= ' (' . ___('Unapplied') . ')';
                }

                $rows[] = [
                    'date' => $v['date'],
                    'type' => $v['type'],
                    'reference' => $v['reference'],
                    'description' => $desc,
                    'debit' => $v['type'] === 'receipt' ? $v['amount'] : 0.0,
                    'credit' => $v['type'] === 'payment' ? $v['amount'] : 0.0,
                    'id' => $v['id'],
                    'is_unapplied' => $isUnapplied,
                    'unapplied_amount' => $v['unapplied'],
                ];
            }
        }

        $typeOrder = ['invoice' => 1, 'invoice_payment' => 2, 'return' => 3, 'payment' => 4, 'receipt' => 5];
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
            'unapplied_payment' => round($unappliedPaymentsTotal, 3),
        ];
    }

    /**
     * Build AP Aging summary as of $asOfDate from the exact same subledger as Supplier Statement.
     */
    public function getAgingSummary(string $asOfDate, ?int $tenantId = null): array
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $asOf = Carbon::parse($asOfDate);

        $subledger = $this->buildSubledger($tenantId, $asOfDate);
        $supplierIds = array_keys($subledger);

        if (empty($supplierIds)) {
            return [
                'aging' => collect(),
                'grandTotals' => [
                    'current' => 0.0,
                    'days_1_30' => 0.0,
                    'days_31_60' => 0.0,
                    'days_61_90' => 0.0,
                    'over_90' => 0.0,
                    'unapplied_payment' => 0.0,
                    'total' => 0.0,
                ],
            ];
        }

        $suppliers = Supplier::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $supplierIds)
            ->get()
            ->keyBy('id');

        $rows = collect();

        foreach ($subledger as $sid => $data) {
            $supplier = $suppliers->get($sid);
            if (!$supplier) {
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

            $unallocatedReturns = array_sum(array_column($data['returns'], 'unallocated'));
            $unappliedPayments = array_sum(array_column($data['vouchers'], 'unapplied'));
            $receiptCredits = 0.0;
            foreach ($data['vouchers'] as $v) {
                if ($v['type'] === 'receipt') {
                    $receiptCredits += $v['amount'];
                }
            }

            $remainingReturn = round($unallocatedReturns, 3);
            foreach (['over_90', 'days_61_90', 'days_31_60', 'days_1_30', 'current'] as $bKey) {
                if ($remainingReturn <= 0.0001) {
                    break;
                }
                $deduct = min($buckets[$bKey], $remainingReturn);
                $buckets[$bKey] = round($buckets[$bKey] - $deduct, 3);
                $remainingReturn = round($remainingReturn - $deduct, 3);
            }

            $remainingPayment = round($unappliedPayments, 3);
            foreach (['over_90', 'days_61_90', 'days_31_60', 'days_1_30', 'current'] as $bKey) {
                if ($remainingPayment <= 0.0001) {
                    break;
                }
                $deduct = min($buckets[$bKey], $remainingPayment);
                $buckets[$bKey] = round($buckets[$bKey] - $deduct, 3);
                $remainingPayment = round($remainingPayment - $deduct, 3);
            }

            if ($receiptCredits > 0.0001) {
                $buckets['current'] = round($buckets['current'] + $receiptCredits, 3);
            }

            $excessPayment = round($remainingReturn + $remainingPayment, 3);
            $total = round(array_sum($buckets) - $excessPayment, 3);

            if (abs($total) < 0.001 && $unappliedPayments < 0.001) {
                continue;
            }

            $rows->push(array_merge($buckets, [
                'supplier' => $supplier,
                'unapplied_payment' => round($unappliedPayments, 3),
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
            'unapplied_payment' => round((float) $aging->sum('unapplied_payment'), 3),
            'total' => round((float) $aging->sum('total'), 3),
        ];

        return compact('aging', 'grandTotals');
    }

    /**
     * Reconcile GL 2101 against AP Aging and the sum of Supplier Statements for a tenant.
     */
    public function reconcile(int $tenantId, ?string $asOfDate = null): array
    {
        $asOfDate = $asOfDate ?? now()->format('Y-m-d');
        $apAccountId = $this->resolveApAccountId($tenantId);

        $glBalance = $apAccountId
            ? (float) JournalItem::where('account_id', $apAccountId)
                ->whereHas('journalEntry', fn ($q) => $q->where('tenant_id', $tenantId)->whereDate('date', '<=', $asOfDate))
                ->selectRaw('COALESCE(SUM(credit - debit), 0) as balance')
                ->value('balance')
            : 0.0;
        $glBalance = round($glBalance, 3);

        $agingReport = $this->getAgingSummary($asOfDate, $tenantId);
        $agingTotal = round((float) $agingReport['grandTotals']['total'], 3);

        $subledger = $this->buildSubledger($tenantId, $asOfDate);
        $statementTotal = 0.0;
        $supplierDiscrepancies = [];

        $agingBySupplier = $agingReport['aging']->keyBy(fn ($r) => (int) $r['supplier']->id);
        $suppliers = Supplier::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', array_keys($subledger))
            ->get()
            ->keyBy('id');

        foreach (array_keys($subledger) as $sid) {
            $stmt = $this->getSupplierStatement($tenantId, (int) $sid, '1900-01-01', $asOfDate);
            $stmtBal = round((float) $stmt['closing_balance'], 3);
            $statementTotal = round($statementTotal + $stmtBal, 3);

            $agingBal = round((float) ($agingBySupplier->get($sid)['total'] ?? 0.0), 3);
            if (abs($stmtBal - $agingBal) > 0.01) {
                $supplierDiscrepancies[] = [
                    'supplier_id' => (int) $sid,
                    'supplier_name' => $suppliers->get($sid)?->name ?? ('#' . $sid),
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
            'unapplied_payment_total' => round((float) $agingReport['grandTotals']['unapplied_payment'], 3),
            'supplier_discrepancies' => $supplierDiscrepancies,
        ];
    }
}
