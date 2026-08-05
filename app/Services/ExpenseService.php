<?php

namespace App\Services;

use App\Models\Expense;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ExpenseService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected PeriodLockService $periodLockService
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

        if (empty($data['reference_number'])) {
            $data['reference_number'] = $this->nextReferenceNumber($tenantId);
        }

        $data['tenant_id'] = $tenantId;
        $data['user_id'] = $data['user_id'] ?? auth()->id();

        if ($attachment) {
            $data['attachment'] = $attachment->store('expenses', 'public');
        }

        return Expense::create($data);
    }

    public function deleteExpense(Expense $expense): void
    {
        if ($expense->attachment) {
            Storage::disk('public')->delete($expense->attachment);
        }

        $expense->delete();
    }
}
