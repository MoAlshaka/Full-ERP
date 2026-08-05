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
        $netSalary = $employee->basic_salary + $data['allowances'] - $data['deductions'];

        return DB::transaction(function () use ($data, $employee, $netSalary) {
            return Payroll::updateOrCreate(
                [
                    'employee_id' => $data['employee_id'],
                    'month' => $data['month'],
                    'year' => $data['year'],
                ],
                [
                    'tenant_id' => TenantContext::id(),
                    'basic_salary' => $employee->basic_salary,
                    'allowances' => $data['allowances'],
                    'deductions' => $data['deductions'],
                    'net_salary' => $netSalary,
                    'status' => 'pending',
                ]
            );
        });
    }

    public function payPayroll(Payroll $payroll): Payroll
    {
        if ($payroll->status === 'paid') {
            throw new \RuntimeException(___('Already paid'));
        }

        $this->periodLockService->assertOpen($payroll->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'));

        return DB::transaction(function () use ($payroll) {
            $payroll->update(['status' => 'paid']);

            $salaryAccount = $this->accountingService->getAccountByCode('5101');
            $cashAccount = $this->accountingService->getAccountByCode('1101');

            if ($salaryAccount && $cashAccount) {
                $description = ___('Salary Payment') . ' - ' . $payroll->employee->name . " ({$payroll->month}/{$payroll->year})";
                $items = [
                    ['account_id' => $salaryAccount->id, 'debit' => $payroll->net_salary, 'credit' => 0, 'description' => $description],
                    ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $payroll->net_salary, 'description' => $description],
                ];

                $this->accountingService->createEntry(
                    $payroll->created_at->format('Y-m-d'),
                    $description,
                    $items,
                    'PAY-' . $payroll->id,
                    'auto'
                );
            }

            return $payroll->fresh();
        });
    }
}
