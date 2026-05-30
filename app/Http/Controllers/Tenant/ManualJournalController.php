<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\Account;
use App\Models\CostCenter;
use App\Services\AccountingService;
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

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request)
    {
        $query = JournalEntry::with(['items.account', 'user'])
            ->where('type', 'manual');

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

        $entries = $query->latest('date')->paginate(15)->withQueryString();
        return view('tenant.journal.index', compact('entries'));
    }

    public function create()
    {
        $accounts = Account::where('is_group', false)->orderBy('code')->get();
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
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.cost_center_id' => 'nullable|exists:cost_centers,id',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        // Validate balance
        $totalDebit = collect($request->lines)->sum(fn($l) => floatval($l['debit'] ?? 0));
        $totalCredit = collect($request->lines)->sum(fn($l) => floatval($l['credit'] ?? 0));

        if (abs($totalDebit - $totalCredit) > 0.001) {
            return back()->withInput()->with(
                'error',
                ___('Unbalanced entry: Total Debit') . " ({$totalDebit}) ≠ " . ___('Total Credit') . " ({$totalCredit})"
            );
        }

        // Validate no zero lines
        foreach ($request->lines as $i => $line) {
            $d = floatval($line['debit'] ?? 0);
            $c = floatval($line['credit'] ?? 0);
            if ($d == 0 && $c == 0) {
                return back()->withInput()->with('error', ___('Line') . ' ' . ($i + 1) . ': ' . ___('Debit and Credit cannot both be zero.'));
            }
            if ($d > 0 && $c > 0) {
                return back()->withInput()->with('error', ___('Line') . ' ' . ($i + 1) . ': ' . ___('A line cannot have both Debit and Credit.'));
            }
        }

        try {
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
        if ($journal->type !== 'manual') {
            return back()->with('error', ___('Only manual journal entries can be deleted.'));
        }
        $journal->items()->delete();
        $journal->delete();
        return redirect()->route('tenant.journal.index')->with('success', ___('Journal entry deleted.'));
    }
}
