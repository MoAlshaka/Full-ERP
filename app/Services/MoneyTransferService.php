<?php

namespace App\Services;

use App\Models\MoneyTransfer;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class MoneyTransferService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
    ) {}

    public function createTransfer(array $data, ?int $tenantId = null): MoneyTransfer
    {
        $tenantId = $tenantId ?? TenantContext::id();
        $this->periodLockService->assertOpen($data['date'] ?? null);

        return DB::transaction(function () use ($data, $tenantId) {
            $transfer = MoneyTransfer::create([
                'tenant_id' => $tenantId,
                'transfer_no' => $data['transfer_no'] ?? $this->documentNumberService->nextMoneyTransfer($tenantId),
                'date' => $data['date'],
                'from_account_id' => $data['from_account_id'],
                'to_account_id' => $data['to_account_id'],
                'amount' => $data['amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->accountingService->createTransfer(
                $transfer->date,
                $transfer->from_account_id,
                $transfer->to_account_id,
                $transfer->amount,
                $transfer->notes,
                $transfer->transfer_no
            );

            return $transfer->load(['fromAccount', 'toAccount']);
        });
    }
}
