<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MoneyTransfer;
use App\Models\Account;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MoneyTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index', 'show']),
            new Middleware('permission:create transfer', only: ['create', 'store']),
            new Middleware('permission:edit transfer', only: ['edit', 'update']),
            new Middleware('permission:delete transfer', only: ['destroy']),
        ];
    }
    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index()
    {
        $transfers = MoneyTransfer::with(['fromAccount', 'toAccount'])
            ->latest()
            ->paginate(15);
        return view('tenant.transfers.index', compact('transfers'));
    }

    public function create()
    {
        $safes = Account::where('is_group', false)
            ->whereIn('type', ['asset'])
            ->orderBy('code')
            ->get();
        return view('tenant.transfers.create', compact('safes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'from_account_id' => 'required|exists:accounts,id|different:to_account_id',
            'to_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;
            $transferNo = 'TRF-' . time();

            // 1. Record the Transfer
            $transfer = MoneyTransfer::create([
                'tenant_id' => $tenantId,
                'transfer_no' => $transferNo,
                'date' => $validated['date'],
                'from_account_id' => $validated['from_account_id'],
                'to_account_id' => $validated['to_account_id'],
                'amount' => $validated['amount'],
                'notes' => $validated['notes'],
            ]);

            // 2. Generate Journal Entry
            $this->accountingService->createTransfer(
                $transfer->date,
                $transfer->from_account_id,
                $transfer->to_account_id,
                $transfer->amount,
                $transfer->notes,
                $transfer->transfer_no
            );

            return redirect()->route('tenant.money-transfers.index')->with('success', ___('Money transferred successfully.'));
        });
    }
}
