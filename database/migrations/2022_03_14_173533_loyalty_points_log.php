<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class LoyaltyPointsLog extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create('loyalty_points_log', function (Blueprint $table) {
           $table->increments('id');
            $table->enum('type', ['visit', 'purchase', 'referrals','membership']);
            $table->bigInteger('points')->nullable();
            $table->bigInteger('order_id')->nullable()->unsigned();
            $table->bigInteger('user_id')->unsigned();
            $table->timestamp('created_on');
            $table->timestamps();
            $table->softDeletes();
       
        });
        Schema::table('loyalty_points_log', function($table) {
            $table->foreign('user_id')->references('id')->on('users');     
            $table->foreign('order_id')->references('id')->on('orders');        
   
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('loyalty_points_log');

    }

}
