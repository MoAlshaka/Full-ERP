<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class HRController extends Controller implements HasMiddleware
{
    protected AccountingService $accountingService;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view employees', only: ['employeesIndex']),
            new Middleware('permission:manage employees', only: ['employeesStore']),
            new Middleware('permission:manage departments', only: ['departmentsIndex', 'departmentsStore', 'departmentsEdit', 'departmentsUpdate', 'departmentsDestroy']),
            new Middleware('permission:manage attendance', only: ['attendanceIndex', 'attendanceStore']),
            new Middleware('permission:manage payroll', only: ['payrollIndex', 'payrollProcess', 'payrollPay']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Department Management
     */
    public function departmentsIndex()
    {
        $departments = Department::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('tenant.hr.departments.index', compact('departments'));
    }

    public function departmentsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
        ]);

        Department::create(array_merge($validated, ['tenant_id' => Auth::user()->tenant_id]));
        
        if($request->ajax()) {
            return response()->json(['message' => ___('Department created.')]);
        }
        return redirect()->back()->with('success', ___('Department created.'));
    }

    public function departmentsEdit(Department $department)
    {
        $department->name_translations = $department->getTranslations('name');
        return response()->json(['data' => $department]);
    }

    public function departmentsUpdate(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
        ]);

        $department->update($validated);

        if($request->ajax()) {
            return response()->json(['message' => ___('Department updated.')]);
        }
        return redirect()->back()->with('success', ___('Department updated.'));
    }

    public function departmentsDestroy(Department $department, Request $request)
    {
        if ($department->employees()->count() > 0) {
            if($request->ajax()) {
                return response()->json(['message' => ___('Cannot delete department because it has employees.')], 403);
            }
            return back()->with('error', ___('Cannot delete department because it has employees.'));
        }

        $department->delete();

        if($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }
        return back()->with('success', ___('Deleted successfully.'));
    }

    /**
     * Employee Management
     */
    public function employeesIndex()
    {
        $departments = Department::where('tenant_id', Auth::user()->tenant_id)->get();
        $employees = Employee::with('department')->where('tenant_id', Auth::user()->tenant_id)->paginate(15);
        return view('tenant.hr.employees.index', compact('employees', 'departments'));
    }

    public function employeesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'job_title' => 'nullable|string',
            'department_id' => 'nullable|exists:departments,id',
            'basic_salary' => 'required|numeric|min:0',
            'joined_at' => 'required|date',
        ]);

        $validated['tenant_id'] = Auth::user()->tenant_id;
        Employee::create($validated);

        return redirect()->back()->with('success', ___('Employee created.'));
    }

    /**
     * Attendance Logic
     */
    public function attendanceIndex(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));
        $employees = Employee::where('status', 'active')->get();
        $attendances = Attendance::where('date', $date)->get()->keyBy('employee_id');

        return view('tenant.hr.attendance.index', compact('employees', 'attendances', 'date'));
    }

    public function attendanceStore(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late,holiday',
            'check_in' => 'nullable',
            'check_out' => 'nullable',
        ]);

        Attendance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            array_merge($data, ['tenant_id' => Auth::user()->tenant_id])
        );

        return response()->json(['success' => true]);
    }

    /**
     * Payroll Logic
     */
    public function payrollIndex(Request $request)
    {
        $month = $request->get('month', date('m'));
        $year = $request->get('year', date('Y'));
        
        $payrolls = Payroll::with('employee')
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        $employees = Employee::where('status', 'active')->get();

        return view('tenant.hr.payroll.index', compact('payrolls', 'employees', 'month', 'year'));
    }

    public function payrollProcess(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month' => 'required|integer',
            'year' => 'required|integer',
            'allowances' => 'required|numeric',
            'deductions' => 'required|numeric',
        ]);

        $employee = Employee::find($validated['employee_id']);
        $netSalary = $employee->basic_salary + $validated['allowances'] - $validated['deductions'];

        return DB::transaction(function() use ($validated, $employee, $netSalary) {
            $payroll = Payroll::updateOrCreate(
                ['employee_id' => $validated['employee_id'], 'month' => $validated['month'], 'year' => $validated['year']],
                [
                    'tenant_id' => Auth::user()->tenant_id,
                    'basic_salary' => $employee->basic_salary,
                    'allowances' => $validated['allowances'],
                    'deductions' => $validated['deductions'],
                    'net_salary' => $netSalary,
                    'status' => 'pending'
                ]
            );

            return redirect()->back()->with('success', ___('Payroll processed for ') . $employee->name);
        });
    }

    public function payrollPay(Payroll $payroll)
    {
        if($payroll->status == 'paid') return redirect()->back()->with('error', 'Already paid');

        return DB::transaction(function() use ($payroll) {
            // 1. Mark as Paid
            $payroll->update(['status' => 'paid']);

            // 2. Accounting Entry (Expense)
            // Debit: Salaries Expense (5101)
            // Credit: Cash (1101)
            $salaryAccount = $this->accountingService->getAccountByCode('5101');
            $cashAccount = $this->accountingService->getAccountByCode('1101');

            if ($salaryAccount && $cashAccount) {
                $description = ___('Salary Payment') . " - " . $payroll->employee->name . " ($payroll->month/$payroll->year)";
                $items = [
                    ['account_id' => $salaryAccount->id, 'debit' => $payroll->net_salary, 'credit' => 0, 'description' => $description],
                    ['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $payroll->net_salary, 'description' => $description]
                ];
                $this->accountingService->createEntry($payroll->created_at->format('Y-m-d'), $description, $items, 'PAY-' . $payroll->id, 'auto');
            }

            return redirect()->back()->with('success', ___('Salary paid and accounting entry generated.'));
        });
    }
}
