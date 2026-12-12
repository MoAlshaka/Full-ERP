<?php

namespace Database\Seeders;

use App\Models\Product;
use Database\Seeders\Demo\DemoDatasetBuilder;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent guard: only seed demo data once on a fresh database
        if (Product::withoutGlobalScopes()->exists()) {
            $this->command?->info('Demo dataset already exists — skipping DemoSeeder.');
            return;
        }

        $builder = new DemoDatasetBuilder($this->command);
        $builder->run();
    }
}
