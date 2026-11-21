<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** deal-deadlines DL-R1.3, R1.4: a deal's five windows, copied once from the hash-checked payload and then frozen. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE escrow_deals ADD COLUMN windows_hours jsonb NULL');
        $steps = ['dispatch', 'transit', 'pickup', 'return', 'collection'];
        $each = implode(' AND ', array_map(fn (string $s): string => "jsonb_typeof(windows_hours->'{$s}') = 'number' AND (windows_hours->>'{$s}') ~ '^[1-9][0-9]*\$'", $steps));
        DB::statement("ALTER TABLE escrow_deals ADD CONSTRAINT escrow_deals_windows_shape CHECK (windows_hours IS NULL OR (jsonb_typeof(windows_hours) = 'object' AND {$each}))");
        DB::unprepared("CREATE OR REPLACE FUNCTION wk_freeze_deal_windows() RETURNS trigger LANGUAGE plpgsql AS \$\$
            BEGIN
                IF OLD.windows_hours IS DISTINCT FROM NEW.windows_hours THEN
                    RAISE EXCEPTION 'escrow_deals.windows_hours is written once, on insert';
                END IF;
                RETURN NEW;
            END \$\$");
        DB::unprepared('CREATE TRIGGER wk_freeze_deal_windows BEFORE UPDATE ON escrow_deals FOR EACH ROW EXECUTE FUNCTION wk_freeze_deal_windows()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS wk_freeze_deal_windows ON escrow_deals');
        DB::unprepared('DROP FUNCTION IF EXISTS wk_freeze_deal_windows()');
        DB::statement('ALTER TABLE escrow_deals DROP CONSTRAINT IF EXISTS escrow_deals_windows_shape');
        DB::statement('ALTER TABLE escrow_deals DROP COLUMN IF EXISTS windows_hours');
    }
};
