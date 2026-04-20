<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AccountingService
{
    /**
     * Create a balanced journal entry.
     * 
     * @param string $date
     * @param string $description
     * @param array $items Array of ['account_id', 'debit', 'credit', 'description']
     * @param string|null $referenceNo
     * @param string $type manual or auto
     * @return JournalEntry
     */
    public function createEntry($date, $description, array $items, $referenceNo = null, $type = 'auto')
    {
        $sumDebit = collect($items)->sum('debit');
        $sumCredit = collect($items)->sum('credit');

        // Allow for tiny floating point differences if any, but ideally they should be exact
        if (abs($sumDebit - $sumCredit) > 0.0001) {
            throw new \Exception(___('Unbalanced Journal Entry: Debit (') . $sumDebit . ') ' . ___('must equal Credit (') . $sumCredit . ')');
        }

        return DB::transaction(function () use ($date, $description, $items, $referenceNo, $type) {
            $tenantId = Auth::guard('admin')->check() ? Auth::guard('admin')->user()->tenant_id : Auth::user()->tenant_id;

            $entry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'date' => $date,
                'reference_no' => $referenceNo,
                'description' => $description,
                'type' => $type,
                'user_id' => Auth::id()
            ]);

            foreach ($items as $item) {
                JournalItem::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $item['account_id'],
                    'debit' => $item['debit'] ?? 0,
                    'credit' => $item['credit'] ?? 0,
                    'description' => $item['description'] ?? null
                ]);
            }

            return $entry;
        });
    }

    /**
     * Helper to find account by code for current tenant.
     */
    public function getAccountByCode($code)
    {
        return Account::where('code', $code)->first();
    }

    /**
     * Create an internal money transfer between two accounts.
     */
    public function createTransfer($date, $fromAccountId, $toAccountId, $amount, $notes = null, $transferNo = null)
    {
        $description = ___('Internal Transfer') . ($transferNo ? " #$transferNo" : '');
        
        $items = [
            [
                'account_id' => $fromAccountId,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description . ($notes ? ": $notes" : '')
            ],
            [
                'account_id' => $toAccountId,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description . ($notes ? ": $notes" : '')
            ]
        ];

        return $this->createEntry($date, $description, $items, $transferNo, 'auto');
    }
}
