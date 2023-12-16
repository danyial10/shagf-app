<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateRedeemLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('redeem_logs', function (Blueprint $table) {
            $table->bigincrements('id');
            $table->bigInteger('card_id')->unsigned();
            $table->float('amount')->nullable();
            $table->string('invoice_no')->nullable();
            $table->bigInteger('user_id')->unsigned();
            $table->timestamp('created_on');
            $table->string('method');
            $table->string('type');
            $table->enum('mode', ['android', 'ios', 'web','pos']);
            $table->timestamps();
            $table->softDeletes();
        });
       

        Schema::table('redeem_logs', function($table) {
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('card_id')->references('id')->on('cards');
        
        });
        
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('redeem_logs');
    }
}
