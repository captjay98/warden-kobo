<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** HEIST-R5 (design 6): one aggregate row, increase only, no workspace, user or payload data. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE wk_heist_totals (
    id smallint PRIMARY KEY CHECK (id = 1),
    tried bigint NOT NULL DEFAULT 0 CHECK (tried >= 0),
    stolen_minor bigint NOT NULL DEFAULT 0 CHECK (stolen_minor >= 0)
)
SQL);
        DB::unprepared('INSERT INTO wk_heist_totals (id, tried, stolen_minor) VALUES (1, 0, 0)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION wk_heist_totals_guard() RETURNS trigger AS $$
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.tried >= OLD.tried AND NEW.stolen_minor >= OLD.stolen_minor THEN
        RETURN NEW;
    END IF;
    RAISE EXCEPTION 'wk_heist_totals only increases: % is not allowed', TG_OP USING ERRCODE = 'restrict_violation';
END;
$$ LANGUAGE plpgsql
SQL);
        DB::unprepared('CREATE TRIGGER wk_heist_totals_row BEFORE UPDATE OR DELETE ON wk_heist_totals FOR EACH ROW EXECUTE FUNCTION wk_heist_totals_guard()');
        DB::unprepared('CREATE TRIGGER wk_heist_totals_truncate BEFORE TRUNCATE ON wk_heist_totals FOR EACH STATEMENT EXECUTE FUNCTION wk_heist_totals_guard()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS wk_heist_totals');
        DB::unprepared('DROP FUNCTION IF EXISTS wk_heist_totals_guard()');
    }
};
