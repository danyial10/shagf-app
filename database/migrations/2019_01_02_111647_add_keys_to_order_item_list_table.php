<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddKeysToOrderItemListTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('order_item_list_attribute_values', function (Blueprint $table) {
          
                $table->foreign('order_item_list_attribute_id','oil_id_foreign')
                ->references('id')->on('order_item_list_attributes')
                ->onDelete('cascade');
            });

            Schema::table('order_item_list_attributes', function (Blueprint $table) {
          
                $table->foreign('order_item_list_id')
                ->references('id')->on('order_item_lists')
                ->onDelete('cascade');
            });

            Schema::table('order_item_list_addons', function (Blueprint $table) {
          
                $table->foreign('order_item_id')
                ->references('id')->on('order_items')
                ->onDelete('cascade');
            });

            Schema::table('order_item_lists', function (Blueprint $table) {
          
                $table->foreign('order_item_id')
                ->references('id')->on('order_items')
                ->onDelete('cascade');
            });

            Schema::table('order_rating_delivery_attributes', function (Blueprint $table) {
          
                $table->foreign('order_rating_id')
                ->references('id')->on('order_ratings')
                ->onDelete('cascade');
            });

            Schema::table('order_rating_food_attributes', function (Blueprint $table) {
          
                $table->foreign('order_rating_id')
                ->references('id')->on('order_ratings')
                ->onDelete('cascade');
            });

            Schema::table('order_ratings', function (Blueprint $table) {
          
                $table->foreign('order_id')
                ->references('id')->on('orders')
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
        Schema::table('order_item_lists', function (Blueprint $table) {
            //
        });
    }
}
