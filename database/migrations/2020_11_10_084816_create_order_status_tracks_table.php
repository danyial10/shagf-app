<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrderStatusTracksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_status_tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('order_status_id');
            $table->integer('updated_user_id');
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    // created by vyshnav
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_status_tracks');
    }
}
