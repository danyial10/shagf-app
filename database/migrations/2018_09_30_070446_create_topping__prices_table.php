<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateToppingPricesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('topping__prices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('topping_id');
            $table->string('size');
            $table->decimal('price', 8, 2); 
           // $table->string('png_image');
            
           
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
        Schema::dropIfExists('topping__prices');
    }
}
