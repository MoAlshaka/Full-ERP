<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FiscalPeriod;
use App\Models\JournalItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\StandardCOASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiscalPeriodTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Fiscal Tenant',
            'domain' => 'fiscal.test',
            'status' => 'active',
        ]);

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        $this->actingAs($this->user);

        (new StandardCOASeeder())->seedForTenant($this->tenant->id);
        $this->artisan('accounts:install-mappings', ['--tenant' => $this->tenant->id])->assertExitCode(0);

        $this->accounting = app(AccountingService::class);
    }

    private function acc(string $code): Account
    {
        return Account::where('tenant_id', $this->tenant->id)->where('code', $code)->firstOrFail();
    }

    public function test_closing_entry_zeroes_revenue_and_expense(): void
    {
        $period = FiscalPeriod::create([
            'tenant_id' => $this->tenant->id,
            'name' => '2026-01',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-01-31',
            'status' => 'open',
        ]);

        $cash = $this->acc('1101');
        $revenue = $this->acc('4100');
        $cogs = $this->acc('5100');
        $expense = $this->acc('6200');
        $retained = $this->acc('3200');

        // Revenue 1000
        $this->accounting->createEntry('2026-01-10', 'Jan Sale', [
            ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 1000],
        ], 'SALE-JAN-1');

        // COGS 400
        $this->accounting->createEntry('2026-01-10', 'Jan COGS', [
            ['account_id' => $cogs->id, 'debit' => 400, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 400],
        ], 'COGS-JAN-1');

        // Expense 150
        $this->accounting->createEntry('2026-01-20', 'Jan Rent', [
            ['account_id' => $expense->id, 'debit' => 150, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 150],
        ], 'EXP-JAN-1');

        $this->artisan('fiscal:close', ['period' => $period->id])->assertExitCode(0);

        $period->refresh();
        $this->assertSame('closed', $period->status);
        $this->assertNotNull($period->closing_entry_id);

        // Sum of movements on every revenue, cogs, and expense account in Jan is 0
        $plAccounts = Account::where('tenant_id', $this->tenant->id)
            ->whereIn('type', ['revenue', 'cogs', 'expense'])
            ->where('is_group', false)
            ->get();

        foreach ($plAccounts as $acc) {
            $debit = (float) JournalItem::where('account_id', $acc->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', ['2026-01-01', '2026-01-31']))
                ->sum('debit');
            $credit = (float) JournalItem::where('account_id', $acc->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', ['2026-01-01', '2026-01-31']))
                ->sum('credit');
            $this->assertEqualsWithDelta(0.0, $credit - $debit, 0.001, "Account {$acc->code} not zeroed after close");
        }

        // Retained earnings 3200 holds net income = 1000 - 400 - 150 = 450
        $reCredit = (float) JournalItem::where('account_id', $retained->id)->sum('credit');
        $reDebit = (float) JournalItem::where('account_id', $retained->id)->sum('debit');
        $this->assertEqualsWithDelta(450.0, $reCredit - $reDebit, 0.001);
    }

    public function test_retained_earnings_equals_cumulative_net_income(): void
    {
        $p1 = FiscalPeriod::create([
            'tenant_id' => $this->tenant->id,
            'name' => '2026-01',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-01-31',
            'status' => 'open',
        ]);
        $p2 = FiscalPeriod::create([
            'tenant_id' => $this->tenant->id,
            'name' => '2026-02',
            'starts_on' => '2026-02-01',
            'ends_on' => '2026-02-28',
            'status' => 'open',
        ]);

        $cash = $this->acc('1101');
        $revenue = $this->acc('4100');
        $expense = $this->acc('6200');
        $retained = $this->acc('3200');

        // Period 1 net income = 500 - 100 = 400
        $this->accounting->createEntry('2026-01-15', 'P1 Rev', [
            ['account_id' => $cash->id, 'debit' => 500, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 500],
        ], 'P1-REV');
        $this->accounting->createEntry('2026-01-20', 'P1 Exp', [
            ['account_id' => $expense->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 100],
        ], 'P1-EXP');

        $this->artisan('fiscal:close', ['period' => $p1->id])->assertExitCode(0);

        // Period 2 net income = 300 - 50 = 250
        $this->accounting->createEntry('2026-02-10', 'P2 Rev', [
            ['account_id' => $cash->id, 'debit' => 300, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 300],
        ], 'P2-REV');
        $this->accounting->createEntry('2026-02-18', 'P2 Exp', [
            ['account_id' => $expense->id, 'debit' => 50, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 50],
        ], 'P2-EXP');

        $this->artisan('fiscal:close', ['period' => $p2->id])->assertExitCode(0);

        $reCredit = (float) JournalItem::where('account_id', $retained->id)->sum('credit');
        $reDebit = (float) JournalItem::where('account_id', $retained->id)->sum('debit');
        $this->assertEqualsWithDelta(650.0, $reCredit - $reDebit, 0.001);
    }

    public function test_period_pl_equals_equity_movement(): void
    {
        $p1 = FiscalPeriod::create([
            'tenant_id' => $this->tenant->id,
            'name' => '2026-01',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-01-31',
            'status' => 'open',
        ]);

        $cash = $this->acc('1101');
        $revenue = $this->acc('4100');
        $expense = $this->acc('6200');
        $capital = $this->acc('3100');

        // Opening capital before period
        $this->accounting->createEntry('2025-12-31', 'Opening Capital', [
            ['account_id' => $cash->id, 'debit' => 2000, 'credit' => 0],
            ['account_id' => $capital->id, 'debit' => 0, 'credit' => 2000],
        ], 'OPEN-CAP');

        $equityBefore = $this->accounting->getBalanceSheet('2025-12-31')['total_equity'];

        // Period 1 activity: +800 rev, -250 exp => +550 net income
        $this->accounting->createEntry('2026-01-12', 'Jan Sale', [
            ['account_id' => $cash->id, 'debit' => 800, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 800],
        ], 'JAN-SALE');
        $this->accounting->createEntry('2026-01-22', 'Jan Exp', [
            ['account_id' => $expense->id, 'debit' => 250, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 250],
        ], 'JAN-EXP');

        $this->artisan('fiscal:close', ['period' => $p1->id])->assertExitCode(0);
        $p1->refresh();

        $pl = $this->accounting->getProfitAndLoss(null, null, $p1);
        $equityAfter = $this->accounting->getBalanceSheet('2026-01-31')['total_equity'];
        $equityMovement = round($equityAfter - $equityBefore, 3);

        $this->assertEqualsWithDelta(550.0, $pl['net_income'], 0.001);
        $this->assertEqualsWithDelta($pl['net_income'], $equityMovement, 0.001);
    }

    public function test_balance_sheet_is_balanced_at_every_period_end(): void
    {
        $periods = [
            FiscalPeriod::create(['tenant_id' => $this->tenant->id, 'name' => '2026-01', 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-31', 'status' => 'open']),
            FiscalPeriod::create(['tenant_id' => $this->tenant->id, 'name' => '2026-02', 'starts_on' => '2026-02-01', 'ends_on' => '2026-02-28', 'status' => 'open']),
            FiscalPeriod::create(['tenant_id' => $this->tenant->id, 'name' => '2026-03', 'starts_on' => '2026-03-01', 'ends_on' => '2026-03-31', 'status' => 'open']),
        ];

        $cash = $this->acc('1101');
        $revenue = $this->acc('4100');
        $expense = $this->acc('6200');

        foreach ($periods as $idx => $period) {
            $revAmount = 500 + ($idx * 200);
            $expAmount = 150 + ($idx * 50);
            $midDate = $period->starts_on->copy()->addDays(10)->format('Y-m-d');

            $this->accounting->createEntry($midDate, "Rev {$period->name}", [
                ['account_id' => $cash->id, 'debit' => $revAmount, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => $revAmount],
            ], "REV-{$period->name}");

            $this->accounting->createEntry($midDate, "Exp {$period->name}", [
                ['account_id' => $expense->id, 'debit' => $expAmount, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => $expAmount],
            ], "EXP-{$period->name}");

            // Close the first two periods, leave the third open to verify both closed & open period ends
            if ($idx < 2) {
                $this->artisan('fiscal:close', ['period' => $period->id])->assertExitCode(0);
            }
        }

        foreach ($periods as $period) {
            $bs = $this->accounting->getBalanceSheet($period->ends_on->format('Y-m-d'));
            $this->assertTrue($bs['is_balanced'], "Balance sheet not balanced at {$period->ends_on->format('Y-m-d')}");
        }
    }

    public function test_cash_flow_classifies_by_account_not_by_wording(): void
    {
        $cash = $this->acc('1101');
        $fixedAsset = $this->acc('1202');

        // Entry 1: described as "payment" (would mislead text-based classifier into operating)
        $this->accounting->createEntry('2026-03-05', 'payment', [
            ['account_id' => $fixedAsset->id, 'debit' => 1200, 'credit' => 0, 'description' => 'payment'],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 1200, 'description' => 'payment'],
        ], 'CF-1');

        // Entry 2: described as "equipment"
        $this->accounting->createEntry('2026-03-10', 'equipment', [
            ['account_id' => $fixedAsset->id, 'debit' => 800, 'credit' => 0, 'description' => 'equipment'],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 800, 'description' => 'equipment'],
        ], 'CF-2');

        $cf = $this->accounting->getCashFlowStatement('2026-03-01', '2026-03-31');

        $this->assertCount(2, $cf['investing']);
        $this->assertEqualsWithDelta(-2000.0, $cf['total_investing'], 0.001);
        $this->assertCount(0, $cf['operating']);
    }
}
