<?php

namespace App\Console\Commands;

use App\Models\JournalEntry;
use App\Models\JournalItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeTestJournalCommand extends Command
{
    protected $signature = 'journal:purge-test {id : The JournalEntry ID to purge} {--force : Actually delete the entry (without --force, runs in dry-run mode)}';

    protected $description = 'Safely remove a single ZZ-TEST journal entry by ID (requires ZZ-TEST reference prefix and --force)';

    public function handle(): int
    {
        $id = (int) $this->argument('id');
        $entry = JournalEntry::withoutGlobalScopes()->with('items.account')->find($id);

        if (!$entry) {
            $this->error("Journal entry #{$id} not found.");
            return self::FAILURE;
        }

        $ref = (string) ($entry->reference_no ?? '');
        if (!str_starts_with($ref, 'ZZ-TEST')) {
            $this->error("Refused: Journal entry #{$entry->id} has reference '{$ref}', which does not start with 'ZZ-TEST'.");
            return self::FAILURE;
        }

        $this->line("Target Journal Entry #{$entry->id}:");
        $this->line("  Tenant ID   : {$entry->tenant_id}");
        $this->line("  Date        : {$entry->date}");
        $this->line("  Reference   : {$ref}");
        $this->line("  Type        : {$entry->type}");
        $this->line("  Description : {$entry->description}");
        foreach ($entry->items as $item) {
            $code = $item->account?->code ?? $item->account_id;
            $this->line(sprintf("    - [%s] Dr=%s | Cr=%s", $code, number_format((float) $item->debit, 2), number_format((float) $item->credit, 2)));
        }

        if (!$this->option('force')) {
            $this->warn('Dry run only. Re-run with --force to delete this ZZ-TEST journal entry.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($entry) {
            JournalItem::where('journal_entry_id', $entry->id)->delete();
            $entry->delete();
        });

        $this->info("Deleted ZZ-TEST journal entry #{$id} ({$ref}) and its lines.");
        return self::SUCCESS;
    }
}
