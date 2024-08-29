<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrderItemListAttributesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_item_list_attributes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_item_list_id')->unsigned();
            $table->string('title'); 
            $table->string('value'); 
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
        Schema::dropIfExists('order_item_list_attributes');
    }
}
