<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('order_status_id');
            
           
            $table->decimal('total_price', 8, 2);  
            $table->string('payment_option');

            $table->date('date_of_purchase');
            $table->string('name');
            $table->longText('address');
            
            $table->string('mobile');
            $table->string('invoice')->nullable();
            
            // $table->foreign('user_id')
            // ->references('id')->on('users')
            // ->onDelete('cascade');
            // $table->foreign('order_status_id')
            // ->references('id')->on('order_status')
            // ->onDelete('cascade');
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
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign('order_items_order_id_foreign');
        });
        Schema::dropIfExists('orders');
    }
}
