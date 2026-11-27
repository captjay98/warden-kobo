<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The reference data every environment needs: the four State Rule Packs (idempotent upserts). */
    public function run(): void
    {
        $this->call(StateRulePackSeeder::class);
    }
}
