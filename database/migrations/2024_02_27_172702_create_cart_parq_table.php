<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCartParqTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cart_parqs', function (Blueprint $table) {
            $table->increments('id');
            
            $table->string('q1');
            $table->string('q1_text');
            $table->string('q2');
            $table->string('q2_text');
            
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
        Schema::dropIfExists('cart_parq');
    }
}
