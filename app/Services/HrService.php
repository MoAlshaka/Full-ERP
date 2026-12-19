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

    /**
     * Summarize monthly attendance records for an employee to connect Attendance -> Payroll.
     */
    public function calculateAttendanceSummary(Employee $employee, int $month, int $year): array
    {
        $records = Attendance::where('employee_id', $employee->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $absentDays = $records->where('status', 'absent')->count();
        $lateDays = $records->where('status', 'late')->count();
        $presentDays = $records->where('status', 'present')->count();

        $dailyRate = (float) $employee->basic_salary / 30;
        $absenceDeduction = round($dailyRate * $absentDays, 2);

        return [
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'late_days' => $lateDays,
            'absence_deduction' => $absenceDeduction,
        ];
    }

    public function processPayroll(array $data): Payroll
    {
        $employee = Employee::findOrFail($data['employee_id']);
        $allowances = max(0, (float) ($data['allowances'] ?? 0));
        $manualDeductions = max(0, (float) ($data['deductions'] ?? 0));

        // Automatically include unpaid absence deductions from Attendance unless explicitly skipped
        $attendanceDeduction = 0.0;
        if (empty($data['skip_attendance_deduction'])) {
            $summary = $this->calculateAttendanceSummary($employee, (int) $data['month'], (int) $data['year']);
            $attendanceDeduction = $summary['absence_deduction'];
        }

        $totalDeductions = round($manualDeductions + $attendanceDeduction, 2);
        $netSalary = max(0, round((float) $employee->basic_salary + $allowances - $totalDeductions, 2));

        return DB::transaction(function () use ($data, $employee, $allowances, $totalDeductions, $netSalary) {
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
                    'deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                    'status' => 'pending',
                ]
            );
        });
    }

    public function payPayroll(Payroll $payroll, string $paymentMethod = 'cash'): Payroll
    {
        $paymentDate = now()->format('Y-m-d');
        $this->periodLockService->assertOpen($paymentDate);

        return DB::transaction(function () use ($payroll, $paymentDate, $paymentMethod) {
            $lockedPayroll = Payroll::lockForUpdate()->findOrFail($payroll->id);

            if ($lockedPayroll->status === 'paid') {
                throw new \RuntimeException(___('Already paid'));
            }

            $tenantId = (int) ($lockedPayroll->tenant_id ?? TenantContext::id());
            /** @var AccountResolver $resolver */
            $resolver = app(AccountResolver::class);
            $hasMappings = \App\Models\AccountMapping::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->exists();

            try {
                $salaryAccount = $resolver->salaryExpense(null, null, $tenantId);
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if ($hasMappings) {
                    throw $e;
                }
                $salaryAccount = $this->accountingService->getAccountByCode('5101')
                    ?? $this->accountingService->getAccountByCode('6100');
            }

            try {
                $cashAccount = $paymentMethod === 'bank'
                    ? $resolver->bank(null, null, $tenantId)
                    : $resolver->cash(null, null, $tenantId);
            } catch (\App\Exceptions\MissingAccountMappingException $e) {
                if ($hasMappings) {
                    throw $e;
                }
                $paymentCode = $paymentMethod === 'bank' ? '1102' : '1101';
                $cashAccount = $this->accountingService->getAccountByCode($paymentCode)
                    ?? $this->accountingService->getAccountByCode('1101');
            }

            if (!$salaryAccount || !$cashAccount) {
                throw new \RuntimeException(___('Salary Expense (5101/6100) or Cash/Bank (1101/1102) account is missing from Chart of Accounts.'));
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
