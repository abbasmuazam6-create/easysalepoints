<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $this->setStatuses(['completed', 'pending', 'cancelled', 'hold']);
    }

    public function down()
    {
        $this->setStatuses(['completed', 'pending', 'cancelled']);
    }

    /**
     * Redefine the allowed values of sales.status.
     *
     * $table->enum() compiles differently per driver: Postgres emits a varchar
     * plus a CHECK constraint, MySQL/MariaDB emit a native ENUM column. Each
     * needs its own statement to widen the allowed set.
     */
    private function setStatuses(array $statuses): void
    {
        $driver = DB::connection()->getDriverName();
        $quoted = implode(', ', array_map(fn ($s) => "'{$s}'", $statuses));

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE sales DROP CONSTRAINT IF EXISTS sales_status_check');
            DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_status_check CHECK (status::text = ANY (ARRAY[{$quoted}]::text[]))");

            return;
        }

        // MySQL / MariaDB
        DB::statement("ALTER TABLE sales MODIFY status ENUM({$quoted}) NOT NULL DEFAULT 'pending'");
    }
};
