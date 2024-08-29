<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCustomizationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customizations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_item_id');
            $table->string('shape');
            $table->string('type');
            $table->string('topping_name');
            $table->string('base_name');
            $table->string('topping_image');
            $table->string('base_image');
            $table->decimal('topping_Price', 8, 2); 
            $table->decimal('base_price', 8, 2);
            $table->decimal('design_price', 8, 2);
            $table->decimal('size_price', 8, 2);
          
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
        Schema::dropIfExists('customizations');
    }
}
