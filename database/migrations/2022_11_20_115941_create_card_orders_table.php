<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCardOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('card_orders', function (Blueprint $table) {
            $table->bigincrements('id');
            $table->bigInteger('user_id')->unsigned();
            $table->string('order_id');
            $table->float('amount')->default(3000);
            $table->text('response')->nullable();
            $table->enum('status', ['payment-pending', 'payment-success']);
            $table->enum('type', ['purchase', 'add-balance']);
            $table->bigInteger('card_id')->unsigned();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('card_orders', function($table) {
            $table->foreign('user_id')->references('id')->on('users');        
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('card_orders');
    }
}
