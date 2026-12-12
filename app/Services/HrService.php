<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class HrService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected PeriodLockService $periodLockService
    ) {}

    public function recordAttendance(array $data): Attendance
    {
        $this->periodLockService->assertOpen($data['date'] ?? null);

        return Attendance::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'date' => $data['date'],
            ],
            array_merge($data, ['tenant_id' => TenantContext::id()])
        );
    }

    public function processPayroll(array $data): Payroll
    {
        $employee = Employee::findOrFail($data['employee_id']);
        $allowances = max(0, (float) ($data['allowances'] ?? 0));
        $deductions = max(0, (float) ($data['deductions'] ?? 0));
        $netSalary = max(0, (float) $employee->basic_salary + $allowances - $deductions);

        return DB::transaction(function () use ($data, $employee, $allowances, $deductions, $netSalary) {
            $existing = Payroll::where('employee_id', $data['employee_id'])
                ->where('month', $data['month'])
                ->where('year', $data['year'])
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'paid') {
                throw new \RuntimeException(___('Cannot modify or reprocess a payroll that has already been paid.'));
            }

            return Payroll::updateOrCreate(
                [
                    'employee_id' => $data['employee_id'],
                    'month' => $data['month'],
                    'year' => $data['year'],
                ],
                [
                    'tenant_id' => TenantContext::id(),
                    'basic_salary' => $employee->basic_salary,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net_salary' => $netSalary,
                    'status' => 'pending',
                ]
            );
        });
    }

    public function payPayroll(Payroll $payroll): Payroll
    {
        $paymentDate = now()->format('Y-m-d');
        $this->periodLockService->assertOpen($paymentDate);

        return DB::transaction(function () use ($payroll, $paymentDate) {
            $lockedPayroll = Payroll::lockForUpdate()->findOrFail($payroll->id);

            if ($lockedPayroll->status === 'paid') {
                throw new \RuntimeException(___('Already paid'));
            }

            $salaryAccount = $this->accountingService->getAccountByCode('5101')
                ?? $this->accountingService->getAccountByCode('6100');
            $cashAccount = $this->accountingService->getAccountByCode('1101');

            if (!$salaryAccount || !$cashAccount) {
                throw new \RuntimeException(___('Salary Expense (5101/6100) or Cash (1101) account is missing from Chart of Accounts.'));
            }

            $lockedPayroll->update(['status' => 'paid']);

            if ((float) $lockedPayroll->net_salary > 0) {
                $description = ___('Salary Payment') . ' - ' . ($lockedPayroll->employee?->name ?? '') . " ({$lockedPayroll->month}/{$lockedPayroll->year})";
                $items = [
                    ['account_id' => $salaryAccount->id, 'debit' => $lockedPayroll->net_salary, 'credit' => 0, 'description' => $description],
                    ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $lockedPayroll->net_salary, 'description' => $description],
                ];

                $this->accountingService->createEntry(
                    $paymentDate,
                    $description,
                    $items,
                    'PAY-' . $lockedPayroll->id,
                    'auto'
                );
            }

            return $lockedPayroll->fresh();
        });
    }
}
