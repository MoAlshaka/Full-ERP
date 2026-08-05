<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Rules\BelongsToTenant;
use App\Services\HrService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class HRController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view employees', only: ['employeesIndex']),
            new Middleware('permission:manage employees', only: ['employeesStore', 'employeesEdit', 'employeesUpdate', 'employeesDestroy']),
            new Middleware('permission:manage departments', only: ['departmentsIndex', 'departmentsStore', 'departmentsEdit', 'departmentsUpdate', 'departmentsDestroy']),
            new Middleware('permission:manage attendance', only: ['attendanceIndex', 'attendanceStore']),
            new Middleware('permission:manage payroll', only: ['payrollIndex', 'payrollProcess', 'payrollPay']),
        ];
    }

    public function __construct(
        protected HrService $hrService
    ) {}

    public function departmentsIndex()
    {
        $departments = Department::all();

        return view('tenant.hr.departments.index', compact('departments'));
    }

    public function departmentsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|array',
            'name.en' => 'required|string|max:255',
            'name.ar' => 'required|string|max:255',
        ]);

        Department::create(array_merge($validated, ['tenant_id' => TenantContext::id()]));

        if ($request->ajax()) {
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

        if ($request->ajax()) {
            return response()->json(['message' => ___('Department updated.')]);
        }

        return redirect()->back()->with('success', ___('Department updated.'));
    }

    public function departmentsDestroy(Department $department, Request $request)
    {
        if ($department->employees()->count() > 0) {
            if ($request->ajax()) {
                return response()->json(['message' => ___('Cannot delete department because it has employees.')], 403);
            }

            return back()->with('error', ___('Cannot delete department because it has employees.'));
        }

        $department->delete();

        if ($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }

        return back()->with('success', ___('Deleted successfully.'));
    }

    public function employeesIndex()
    {
        $departments = Department::all();
        $employees = Employee::with('department')->paginate(15);

        return view('tenant.hr.employees.index', compact('employees', 'departments'));
    }

    public function employeesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'department_id' => ['nullable', new BelongsToTenant('departments')],
            'basic_salary' => 'required|numeric|min:0',
            'joined_at' => 'required|date',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['tenant_id'] = TenantContext::id();
        Employee::create($validated);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Employee created.')]);
        }

        return redirect()->back()->with('success', ___('Employee created.'));
    }

    public function employeesEdit(Employee $employee)
    {
        $employee->load('department:id,name');

        return response()->json(['data' => $employee]);
    }

    public function employeesUpdate(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'department_id' => ['nullable', new BelongsToTenant('departments')],
            'basic_salary' => 'required|numeric|min:0',
            'joined_at' => 'required|date',
            'status' => 'required|in:active,inactive',
        ]);

        $employee->update($validated);

        if ($request->ajax()) {
            return response()->json(['message' => ___('Employee updated.')]);
        }

        return redirect()->back()->with('success', ___('Employee updated.'));
    }

    public function employeesDestroy(Employee $employee, Request $request)
    {
        if ($employee->payrolls()->where('status', 'paid')->exists()) {
            if ($request->ajax()) {
                return response()->json(['message' => ___('Cannot delete employee with paid payroll records.')], 403);
            }

            return back()->with('error', ___('Cannot delete employee with paid payroll records.'));
        }

        $employee->payrolls()->delete();
        $employee->attendances()->delete();
        $employee->delete();

        if ($request->ajax()) {
            return response()->json(['message' => ___('Deleted successfully.')]);
        }

        return back()->with('success', ___('Deleted successfully.'));
    }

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
            'employee_id' => ['required', new BelongsToTenant('employees')],
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late,holiday',
            'check_in' => 'nullable',
            'check_out' => 'nullable',
        ]);

        $this->hrService->recordAttendance($data);

        return response()->json(['success' => true]);
    }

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
            'employee_id' => ['required', new BelongsToTenant('employees')],
            'month' => 'required|integer',
            'year' => 'required|integer',
            'allowances' => 'required|numeric',
            'deductions' => 'required|numeric',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $this->hrService->processPayroll($validated);

        return redirect()->back()->with('success', ___('Payroll processed for ') . $employee->name);
    }

    public function payrollPay(Payroll $payroll)
    {
        try {
            $this->hrService->payPayroll($payroll);

            return redirect()->back()->with('success', ___('Salary paid and accounting entry generated.'));
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
