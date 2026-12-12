<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\MoneyTransfer;
use App\Rules\BelongsToTenant;
use App\Services\MoneyTransferService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MoneyTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports', only: ['index']),
            new Middleware('permission:create transfer', only: ['create', 'store']),
        ];
    }

    public function __construct(
        protected MoneyTransferService $moneyTransferService
    ) {}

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
            ->where('type', 'asset')
            ->where(function ($q) {
                $q->where('code', 'like', '1101%')
                    ->orWhere('code', 'like', '1102%');
            })
            ->orderBy('code')
            ->get();

        return view('tenant.transfers.create', compact('safes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'from_account_id' => ['required', new BelongsToTenant('accounts'), 'different:to_account_id'],
            'to_account_id' => ['required', new BelongsToTenant('accounts')],
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string',
        ]);

        $this->moneyTransferService->createTransfer($validated, TenantContext::id());

        return redirect()->route('tenant.money-transfers.index')->with('success', ___('Money transferred successfully.'));
    }
}
