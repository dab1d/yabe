<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'pgsql';

    public function up(): void
    {
        DB::connection($this->getConnection())->unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION make_deposit(p_amount NUMERIC, p_user_id INTEGER)
            RETURNS VOID AS $$
                WITH new_transaction AS (
                    INSERT INTO "transaction" (amount, id_user)
                    VALUES (p_amount, p_user_id)
                    RETURNING id
                )
                INSERT INTO deposit (id_transaction)
                SELECT id FROM new_transaction;
            $$ LANGUAGE sql;
            SQL);
    }

    public function down(): void
    {
        DB::connection($this->getConnection())->statement('DROP FUNCTION IF EXISTS make_deposit(NUMERIC, INTEGER)');
    }
};
