<?php

namespace Database\Seeders;

use Database\Seeders\Demo\DemoDatasetBuilder;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $builder = new DemoDatasetBuilder($this->command);
        $builder->run();
    }
}
