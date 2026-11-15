<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Task 3.2: append-only triggers (R4.2) and the deferred balance trigger (R4.3).
 * Reversals are new postings; nothing here is ever edited or deleted.
 */
return new class extends Migration
{
    private const APPEND_ONLY = ['kobo_entries', 'kobo_postings', 'warden_approvals', 'escrow_events'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION wk_reject_mutation() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION '% is append-only: % is not allowed', TG_TABLE_NAME, TG_OP USING ERRCODE = 'restrict_violation';
END;
$$ LANGUAGE plpgsql
SQL);

        foreach (self::APPEND_ONLY as $table) {
            DB::unprepared("CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION wk_reject_mutation()");
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION wk_assert_posting_balanced() RETURNS trigger AS $$
DECLARE
    debits bigint;
    credits bigint;
BEGIN
    SELECT COALESCE(SUM(amount_minor) FILTER (WHERE direction = 'debit'), 0)::bigint,
           COALESCE(SUM(amount_minor) FILTER (WHERE direction = 'credit'), 0)::bigint
      INTO debits, credits
      FROM kobo_entries WHERE posting_id = NEW.posting_id;
    IF debits <> credits THEN
        RAISE EXCEPTION 'posting % is not balanced: debit % credit %', NEW.posting_id, debits, credits USING ERRCODE = 'check_violation';
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql
SQL);

        DB::unprepared('CREATE CONSTRAINT TRIGGER kobo_entries_balance AFTER INSERT ON kobo_entries DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION wk_assert_posting_balanced()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS kobo_entries_balance ON kobo_entries');
        DB::unprepared('DROP FUNCTION IF EXISTS wk_assert_posting_balanced()');

        foreach (self::APPEND_ONLY as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_append_only ON {$table}");
        }
        DB::unprepared('DROP FUNCTION IF EXISTS wk_reject_mutation()');
    }
};
