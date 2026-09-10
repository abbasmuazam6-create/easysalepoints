<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // ✅ Drop the old constraint and add new one with 'hold'
        DB::statement("ALTER TABLE sales DROP CONSTRAINT sales_status_check");
        DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_status_check CHECK (status::text = ANY (ARRAY['completed'::character varying, 'pending'::character varying, 'cancelled'::character varying, 'hold'::character varying]::text[]))");
    }

    public function down()
    {
        DB::statement("ALTER TABLE sales DROP CONSTRAINT sales_status_check");
        DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_status_check CHECK (status::text = ANY (ARRAY['completed'::character varying, 'pending'::character varying, 'cancelled'::character varying]::text[]))");
    }
};