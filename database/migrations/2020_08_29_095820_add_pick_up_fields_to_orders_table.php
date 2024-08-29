<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPickUpFieldsToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
          $table->bigInteger('store_id')->unsigned();
          $table->string('transaction_type');
          $table->string('pick_up_time')->nullable();

          $table->string('schedule_from')->nullable()->change();
          $table->string('schedule_to')->nullable()->change();
          $table->string('street')->nullable()->change();
          $table->string('building')->nullable()->change();
          $table->string('area_name')->nullable()->change();
          $table->bigInteger('area_code')->unsigned()->nullable()->change();
          $table->string('landmark')->nullable()->change();
          $table->string('flat_name')->nullable()->change();
          $table->string('address_type')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
}
