<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpenseService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService,
        protected AccountingService $accountingService
    ) {}

    public function nextReferenceNumber(?int $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::id();

        return $this->documentNumberService->nextExpense($tenantId, 'EXP-');
    }

    public function createExpense(array $data, ?UploadedFile $attachment = null, ?int $tenantId = null): Expense
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $this->periodLockService->assertOpen($data['date'] ?? null);

        return DB::transaction(function () use ($data, $attachment, $tenantId) {
            if (empty($data['reference_number'])) {
                $data['reference_number'] = $this->nextReferenceNumber($tenantId);
            }

            $data['tenant_id'] = $tenantId;
            $data['user_id'] = $data['user_id'] ?? auth()->id();

            if ($attachment) {
                $data['attachment'] = $attachment->store('expenses', 'public');
            }

            $expense = Expense::create($data);

            $this->recordAccountingEntry($expense);

            return $expense;
        });
    }

    public function deleteExpense(Expense $expense): void
    {
        $this->periodLockService->assertOpen($expense->date);

        DB::transaction(function () use ($expense) {
            $this->accountingService->reverseEntriesByReference(
                $expense->reference_number,
                now()->format('Y-m-d'),
                ___('Expense Reversal')
            );

            if ($expense->attachment) {
                Storage::disk('public')->delete($expense->attachment);
            }

            $expense->delete();
        });
    }

    protected function recordAccountingEntry(Expense $expense): void
    {
        $amount = (float) $expense->amount;
        if ($amount <= 0) {
            return;
        }

        $expenseAcc = $this->accountingService->getAccountByCode('6300')
            ?? $this->accountingService->getAccountByCode('6200')
            ?? $this->accountingService->getAccountByCode('6100')
            ?? Account::where('tenant_id', $expense->tenant_id)
                ->where('type', 'expense')
                ->where('is_group', false)
                ->first();

        $paymentCode = strtolower((string) ($expense->payment_method ?? 'cash')) === 'bank' ? '1102' : '1101';
        $cashAcc = $this->accountingService->getAccountByCode($paymentCode)
            ?? $this->accountingService->getAccountByCode('1101');

        if (!$expenseAcc || !$cashAcc) {
            return;
        }

        $description = ___('Expense #') . $expense->reference_number . ($expense->title ? ' - ' . $expense->title : '');

        $this->accountingService->createEntry(
            $expense->date,
            $description,
            [
                [
                    'account_id' => $expenseAcc->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => $description,
                ],
                [
                    'account_id' => $cashAcc->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => $description,
                ],
            ],
            $expense->reference_number,
            'auto'
        );
    }
}
