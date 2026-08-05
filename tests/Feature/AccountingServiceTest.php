<?php

namespace Tests\Feature;

use App\Services\AccountingService;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccountingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AccountingService $accountingService;
    protected User $user;
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_owner' => true,
        ]);

        Auth::login($this->user);
        setPermissionsTeamId($this->tenant->id);

        $this->accountingService = app(AccountingService::class);
    }

    /**
     * Test creating a balanced journal entry.
     */
    public function test_create_balanced_journal_entry()
    {
        // Create test accounts
        $cashAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $salesAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '4001',
            'name' => 'Sales Revenue',
            'type' => 'revenue',
        ]);

        $items = [
            [
                'account_id' => $cashAccount->id,
                'debit' => 1000,
                'credit' => 0,
                'description' => 'Cash received',
            ],
            [
                'account_id' => $salesAccount->id,
                'debit' => 0,
                'credit' => 1000,
                'description' => 'Sales revenue',
            ],
        ];

        $entry = $this->accountingService->createEntry(
            '2026-01-15',
            'Test journal entry',
            $items,
            'REF001'
        );

        $this->assertInstanceOf(JournalEntry::class, $entry);
        $this->assertEquals($this->tenant->id, $entry->tenant_id);
        $this->assertEquals('2026-01-15', $entry->date);
        $this->assertEquals('Test journal entry', $entry->description);
        $this->assertEquals('REF001', $entry->reference_no);
        $this->assertEquals(2, $entry->items->count());
    }

    /**
     * Test creating an unbalanced journal entry throws exception.
     */
    public function test_create_unbalanced_journal_entry_throws_exception()
    {
        $cashAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $items = [
            [
                'account_id' => $cashAccount->id,
                'debit' => 1000,
                'credit' => 0,
                'description' => 'Unbalanced entry',
            ],
        ];

        $this->expectException(\Exception::class);

        $this->accountingService->createEntry(
            '2026-01-15',
            'Test unbalanced entry',
            $items
        );
    }

    /**
     * Test getting account by code.
     */
    public function test_get_account_by_code()
    {
        $account = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $retrievedAccount = $this->accountingService->getAccountByCode('1101');

        $this->assertEquals($account->id, $retrievedAccount->id);
        $this->assertEquals('1101', $retrievedAccount->code);
    }

    /**
     * Test creating internal money transfer.
     */
    public function test_create_internal_transfer()
    {
        $fromAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $toAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1102',
            'name' => 'Bank',
            'type' => 'asset',
        ]);

        $entry = $this->accountingService->createTransfer(
            '2026-01-15',
            $fromAccount->id,
            $toAccount->id,
            500,
            'Transfer cash to bank',
            'TRF001'
        );

        $this->assertInstanceOf(JournalEntry::class, $entry);
        $this->assertEquals('TRF001', $entry->reference_no);
        $this->assertEquals(2, $entry->items->count());

        // Verify debit and credit amounts
        $debitItem = $entry->items->where('debit', '>', 0)->first();
        $creditItem = $entry->items->where('credit', '>', 0)->first();

        $this->assertEquals(500, $debitItem->debit);
        $this->assertEquals(500, $creditItem->credit);
    }

    /**
     * Test generating balance sheet.
     */
    public function test_get_balance_sheet()
    {
        // Create accounts
        $cashAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $liabilityAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '2001',
            'name' => 'Accounts Payable',
            'type' => 'liability',
        ]);

        $equityAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '3001',
            'name' => 'Owner\'s Equity',
            'type' => 'equity',
        ]);

        // Create journal entry
        $items = [
            [
                'account_id' => $cashAccount->id,
                'debit' => 1000,
                'credit' => 0,
                'description' => 'Cash received',
            ],
            [
                'account_id' => $equityAccount->id,
                'debit' => 0,
                'credit' => 1000,
                'description' => 'Owner investment',
            ],
        ];

        $this->accountingService->createEntry(
            '2026-01-15',
            'Owner investment',
            $items
        );

        $balanceSheet = $this->accountingService->getBalanceSheet('2026-01-15');

        $this->assertIsArray($balanceSheet);
        $this->assertArrayHasKey('assets', $balanceSheet);
        $this->assertArrayHasKey('liabilities', $balanceSheet);
        $this->assertArrayHasKey('equity', $balanceSheet);
        $this->assertArrayHasKey('total_assets', $balanceSheet);
        $this->assertArrayHasKey('total_liabilities', $balanceSheet);
        $this->assertArrayHasKey('total_equity', $balanceSheet);
        $this->assertArrayHasKey('is_balanced', $balanceSheet);
        $this->assertTrue($balanceSheet['is_balanced']);
    }

    /**
     * Test generating cash flow statement.
     */
    public function test_get_cash_flow_statement()
    {
        // Create cash accounts
        $cashAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1101',
            'name' => 'Cash',
            'type' => 'asset',
        ]);

        $bankAccount = Account::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => '1102',
            'name' => 'Bank',
            'type' => 'asset',
        ]);

        // Create operating activity entry
        $items = [
            [
                'account_id' => $cashAccount->id,
                'debit' => 1000,
                'credit' => 0,
                'description' => 'Cash sale invoice',
            ],
            [
                'account_id' => Account::factory()->create([
                    'tenant_id' => $this->tenant->id,
                    'code' => '4001',
                    'name' => 'Sales Revenue',
                    'type' => 'revenue',
                ])->id,
                'debit' => 0,
                'credit' => 1000,
                'description' => 'Sales revenue',
            ],
        ];

        $this->accountingService->createEntry(
            '2026-01-15',
            'Cash sale',
            $items
        );

        $cashFlow = $this->accountingService->getCashFlowStatement('2026-01-01', '2026-01-31');

        $this->assertIsArray($cashFlow);
        $this->assertArrayHasKey('operating', $cashFlow);
        $this->assertArrayHasKey('investing', $cashFlow);
        $this->assertArrayHasKey('financing', $cashFlow);
        $this->assertArrayHasKey('total_operating', $cashFlow);
        $this->assertArrayHasKey('net_cash_flow', $cashFlow);
        $this->assertArrayHasKey('beginning_cash', $cashFlow);
        $this->assertArrayHasKey('ending_cash', $cashFlow);
    }
}
