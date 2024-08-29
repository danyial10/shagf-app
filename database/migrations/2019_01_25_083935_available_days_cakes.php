<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AvailableDaysCakes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('available_days_cakes', function (Blueprint $table) {
            $table->bigInteger('available_day_id')->unsigned();
            $table->bigInteger('cake_id')->unsigned();

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('available_days_cakes', function (Blueprint $table) {
            //
        });
    }
}
