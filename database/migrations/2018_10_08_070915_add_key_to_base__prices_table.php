<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddKeyToBasePricesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('base__prices', function (Blueprint $table) {
            $table->bigInteger('base_id')->unsigned()->change();
            $table->foreign('base_id')
            ->references('id')->on('bases')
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
        Schema::table('base__prices', function (Blueprint $table) {
            //
        });
    }
}
