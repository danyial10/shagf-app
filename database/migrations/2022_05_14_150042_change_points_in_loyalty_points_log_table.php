<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangePointsInLoyaltyPointsLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('loyalty_points_log', function (Blueprint $table) {
            DB::statement("ALTER TABLE loyalty_points_log MODIFY COLUMN points float");

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loyalty_points_log', function (Blueprint $table) {
            //
        });
    }
}
