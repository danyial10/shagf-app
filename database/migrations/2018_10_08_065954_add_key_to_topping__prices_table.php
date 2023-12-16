<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddKeyToToppingPricesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('topping__prices', function (Blueprint $table) {
            $table->bigInteger('topping_id')->unsigned()->change();
            $table->foreign('topping_id')
            ->references('id')->on('toppings')
            ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('topping__prices', function (Blueprint $table) {
            //
        });
    }
}
