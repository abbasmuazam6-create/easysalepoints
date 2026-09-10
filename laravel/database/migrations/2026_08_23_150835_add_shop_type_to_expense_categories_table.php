// database/migrations/xxxx_xx_xx_add_shop_type_to_expense_categories_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('expense_categories', 'shop_type')) {
                $table->string('shop_type')->default('auto-parts')->after('shop_id');
            }
        });
    }

    public function down()
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropColumn('shop_type');
        });
    }
};