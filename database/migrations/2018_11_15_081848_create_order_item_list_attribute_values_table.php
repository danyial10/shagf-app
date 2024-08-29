<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrderItemListAttributeValuesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_item_list_attribute_values', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_item_list_attribute_id')->unsigned();
            $table->string('title'); 
           
            $table->string('qty'); 
            $table->decimal('price', 8, 2); 
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_item_list_attribute_values');
    }
}
