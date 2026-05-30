<?php

namespace App\Console\Commands;

use App\Services\RecurringInvoiceService;
use Illuminate\Console\Command;

class GenerateRecurringInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recurring:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate all due recurring invoices';

    /**
     * Execute the console command.
     */
    public function handle(RecurringInvoiceService $recurringInvoiceService)
    {
        $this->info('Generating recurring invoices...');

        $generated = $recurringInvoiceService->generateAllDueInvoices();

        $count = count($generated);

        if ($count > 0) {
            $this->info("Successfully generated {$count} invoice(s).");

            foreach ($generated as $invoice) {
                $this->line("- Invoice #{$invoice->invoice_no} for {$invoice->customer->name}: " . number_format($invoice->total_amount, 2));
            }
        } else {
            $this->info('No invoices were due for generation.');
        }

        return Command::SUCCESS;
    }
}
