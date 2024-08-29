<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePaymentsDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payments_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('order_id');
            $table->bigInteger('tracking_id');
            $table->string('bank_ref_no');
            $table->string('order_status');
            $table->string('failure_message');
            $table->string('payment_mode');
            $table->string('card_name');
            $table->string('status_code');
            $table->string('status_message');
            $table->string('currency');
            $table->integer('amount');
            $table->string('billing_name');
            $table->string('billing_address');
            $table->string('billing_city');
            $table->string('billing_state');
            $table->bigInteger('billing_zip')->unsigned()->default(0);
            $table->string('billing_country');
            $table->bigInteger('billing_tel')->unsigned()->default(0);
            $table->string('billing_email');
            $table->string('delivery_name');
            $table->string('delivery_address');
            $table->string('delivery_city');
            $table->string('delivery_state');
            $table->bigInteger('delivery_zip')->unsigned()->default(0);
            $table->string('delivery_country');
            $table->bigInteger('delivery_tel')->unsigned()->default(0);
            $table->string('merchant_param1');
            $table->string('merchant_param2');
            $table->string('merchant_param3');
            $table->string('merchant_param4');
            $table->string('merchant_param5');
            $table->string('vault');
            $table->string('offer_type');
            $table->string('offer_code');
            $table->integer('discount_value');
            $table->integer('mer_amount');
            $table->string('eci_value');
            $table->string('card_holder_name');
            $table->string('bank_receipt_no');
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
        Schema::dropIfExists('payments_details');
    }
}
