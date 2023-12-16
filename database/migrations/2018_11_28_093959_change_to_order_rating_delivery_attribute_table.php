<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeToOrderRatingDeliveryAttributeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('order_rating_delivery_attributes', function (Blueprint $table) {
            $table->renameColumn('order_id', 'order_rating_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('order_rating_delivery_attributes', function (Blueprint $table) {
            //
        });
    }
}
