<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnInBranchesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->time('opening_time')->nullable()->after('city_id');
            $table->time('closing_time')->nullable()->after('opening_time');
            $table->enum('online_payment', ['yes', 'no'])->nullable()->after('closing_time');
            $table->enum('cod', ['yes', 'no'])->nullable()->after('online_payment');
            $table->enum('pickup', ['yes', 'no'])->nullable()->after('cod');
            $table->enum('shop_closed', ['yes', 'no'])->nullable()->after('pickup');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['opening_time', 'closing_time', 'online_payment', 'cod', 'pickup', 'shop_closed']);
        });
    }
}
