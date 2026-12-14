<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\FiscalPeriod;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Services\AccountResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CloseFiscalPeriodCommand extends Command
{
    protected $signature = 'fiscal:close {period : The FiscalPeriod ID to close}';

    protected $description = 'Close an open fiscal period and post a closing entry into Retained Earnings (3900)';

    public function handle(AccountResolver $resolver): int
    {
        $periodId = (int) $this->argument('period');

        try {
            $result = DB::transaction(function () use ($periodId, $resolver) {
                $period = FiscalPeriod::withoutGlobalScopes()->lockForUpdate()->findOrFail($periodId);

                if ($period->status === 'closed') {
                    throw new \RuntimeException("Fiscal period #{$period->id} ({$period->name}) is already closed.");
                }

                $laterClosed = FiscalPeriod::withoutGlobalScopes()
                    ->where('tenant_id', $period->tenant_id)
                    ->whereDate('starts_on', '>', $period->starts_on->format('Y-m-d'))
                    ->where('status', 'closed')
                    ->exists();

                if ($laterClosed) {
                    throw new \RuntimeException("Cannot close period {$period->name} because a later period is already closed.");
                }

                $retainedEarnings = $resolver->retainedEarnings(null, null, (int) $period->tenant_id);

                $plAccounts = Account::withoutGlobalScopes()
                    ->where('tenant_id', $period->tenant_id)
                    ->whereIn('type', ['revenue', 'cogs', 'expense'])
                    ->where('is_group', false)
                    ->get();

                $fromDate = $period->starts_on->format('Y-m-d');
                $toDate = $period->ends_on->format('Y-m-d');

                $closingLines = [];
                $netIncome = 0.0;

                foreach ($plAccounts as $acc) {
                    $sums = JournalItem::where('account_id', $acc->id)
                        ->whereHas('journalEntry', function ($q) use ($period, $fromDate, $toDate) {
                            $q->where('tenant_id', $period->tenant_id)
                                ->whereBetween('date', [$fromDate, $toDate]);
                        })
                        ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                        ->first();

                    $debit = (float) ($sums->total_debit ?? 0);
                    $credit = (float) ($sums->total_credit ?? 0);
                    $netCredit = round($credit - $debit, 3);

                    if (abs($netCredit) < 0.001) {
                        continue;
                    }

                    // Positive netCredit (e.g. Revenue) -> Debit account to zero it, contributes + to netIncome
                    // Negative netCredit (e.g. Expense/COGS) -> Credit account to zero it, contributes - to netIncome
                    if ($netCredit > 0) {
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => $netCredit,
                            'credit' => 0,
                            'description' => "Close {$acc->code} for period {$period->name}",
                        ];
                    } else {
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => 0,
                            'credit' => abs($netCredit),
                            'description' => "Close {$acc->code} for period {$period->name}",
                        ];
                    }

                    $netIncome += $netCredit;
                }

                $closingEntry = null;
                if (!empty($closingLines)) {
                    $netIncome = round($netIncome, 3);
                    if (abs($netIncome) >= 0.001) {
                        $closingLines[] = [
                            'account_id' => $retainedEarnings->id,
                            'debit' => $netIncome < 0 ? abs($netIncome) : 0,
                            'credit' => $netIncome > 0 ? $netIncome : 0,
                            'description' => "Transfer net income for period {$period->name} to Retained Earnings",
                        ];
                    }

                    $closingEntry = JournalEntry::withoutGlobalScopes()->create([
                        'tenant_id' => $period->tenant_id,
                        'date' => $toDate,
                        'reference_no' => 'CLOSE-' . $period->id,
                        'description' => "Fiscal Period Closing: {$period->name}",
                        'type' => 'auto',
                        'user_id' => Auth::id(),
                    ]);

                    foreach ($closingLines as $line) {
                        JournalItem::create([
                            'journal_entry_id' => $closingEntry->id,
                            'account_id' => $line['account_id'],
                            'debit' => $line['debit'],
                            'credit' => $line['credit'],
                            'description' => $line['description'],
                        ]);
                    }
                }

                $period->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'closing_entry_id' => $closingEntry?->id,
                ]);

                return $period;
            });

            $this->info("Fiscal period {$result->name} closed successfully.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
