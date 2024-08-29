<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrdersBuddiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_buddies', function (Blueprint $table) {
            $table->increments('id');
            
            $table->string('name');
            $table->integer('mobile');
            $table->unsignedInteger('country_code_id');
            $table->foreign('country_code_id')
                ->references('id')->on('country_codes')
                ->onDelete('cascade');
            
            $table->unsignedBigInteger('order_id');
            $table->foreign('order_id')
                ->references('id')->on('orders')
                ->onDelete('cascade');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_buddies');
    }
}
