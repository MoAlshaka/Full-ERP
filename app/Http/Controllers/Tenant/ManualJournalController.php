<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\Account;
use App\Models\CostCenter;
use App\Rules\BelongsToTenant;
use App\Services\AccountingService;
use App\Services\PeriodLockService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ManualJournalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view coa', only: ['index', 'show']),
            new Middleware('permission:manage accounting', only: ['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    protected AccountingService $accountingService;
    protected PeriodLockService $periodLockService;

    public function __construct(AccountingService $accountingService, PeriodLockService $periodLockService)
    {
        $this->accountingService = $accountingService;
        $this->periodLockService = $periodLockService;
    }

    public function index(Request $request)
    {
        $query = JournalEntry::with(['items.account', 'user']);

        if ($request->filled('type') && in_array($request->type, ['manual', 'auto'], true)) {
            $query->where('type', $request->type);
        }

        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->to);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('reference_no', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        $entries = $query->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();
        return view('tenant.journal.index', compact('entries'));
    }

    public function create()
    {
        $tenantId = \App\Support\TenantContext::optional();
        $controlIds = [];
        if ($tenantId) {
            $resolver = app(\App\Services\AccountResolver::class);
            foreach (['ar', 'ap'] as $key) {
                try {
                    $controlIds[] = (int) $resolver->resolve($key, null, null, $tenantId)->id;
                } catch (\Throwable $e) {
                    // Fallback handled by code filter below
                }
            }
        }

        $accounts = Account::where('is_group', false)
            ->whereNotIn('code', ['1103', '2101'])
            ->when(!empty($controlIds), fn ($q) => $q->whereNotIn('id', $controlIds))
            ->orderBy('code')
            ->get();

        $costCenters = CostCenter::where('status', 1)->get();
        return view('tenant.journal.create', compact('accounts', 'costCenters'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'description' => 'required|string|max:500',
            'reference_no' => 'nullable|string|max:100',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => ['required', new BelongsToTenant('accounts')],
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.cost_center_id' => ['nullable', new BelongsToTenant('cost_centers')],
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        $validationError = $this->accountingService->validateManualJournalLines($request->lines);
        if ($validationError) {
            return back()->withInput()->with('error', $validationError);
        }

        try {
            $this->periodLockService->assertOpen($request->date);
            $items = collect($request->lines)->map(fn($line) => [
                'account_id'     => $line['account_id'],
                'debit'          => floatval($line['debit'] ?? 0),
                'credit'         => floatval($line['credit'] ?? 0),
                'cost_center_id' => $line['cost_center_id'] ?? null,
                'description'    => $line['description'] ?? $request->description,
            ])->toArray();

            $entry = $this->accountingService->createEntry(
                $request->date,
                $request->description,
                $items,
                $request->reference_no,
                'manual'
            );

            return redirect()->route('tenant.journal.index')
                ->with('success', ___('Journal entry saved successfully. #') . $entry->id);
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(JournalEntry $journal)
    {
        $journal->load(['items.account', 'items.costCenter', 'user']);
        return view('tenant.journal.show', compact('journal'));
    }

    public function destroy(JournalEntry $journal)
    {
        try {
            $this->accountingService->deleteManualEntry($journal);

            return redirect()->route('tenant.journal.index')->with('success', ___('Journal entry deleted.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
