<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCartBuddiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cart_buddies', function (Blueprint $table) {
            $table->increments('id');
            
            $table->string('name');
            $table->integer('mobile');
            $table->unsignedInteger('country_code_id');
            $table->foreign('country_code_id')
                ->references('id')->on('country_codes')
                ->onDelete('cascade');
            
            $table->unsignedInteger('cart_id');
            $table->foreign('cart_id')
                ->references('id')->on('cart')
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
        Schema::dropIfExists('cart_buddies');
    }
}
