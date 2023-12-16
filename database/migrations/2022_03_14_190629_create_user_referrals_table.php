<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateUserReferralsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->unsigned();
            $table->bigInteger('referred_by')->unsigned();
            $table->timestamp('created_on');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('user_referrals', function($table) {
            $table->foreign('user_id')->references('id')->on('users');      
            $table->foreign('referred_by')->references('id')->on('users');        
  
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_referrals');
    }
}
