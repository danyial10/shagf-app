<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdatePaymentDetailsTableFieldsNullable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payments_details', function (Blueprint $table) {
            $table->bigInteger('tracking_id')->nullable()->change();
            $table->string('bank_ref_no')->nullable()->change();
            $table->string('order_status')->nullable()->change();
            $table->string('failure_message')->nullable()->change();
            $table->string('payment_mode')->nullable()->change();
            $table->string('card_name')->nullable()->change();
            $table->string('status_code')->nullable()->change();
            $table->string('status_message')->nullable()->change();
            $table->string('currency')->nullable()->change();
            $table->string('billing_name')->nullable()->change();
            $table->string('billing_address')->nullable()->change();
            $table->string('billing_city')->nullable()->change();
            $table->string('billing_state')->nullable()->change();
            $table->bigInteger('billing_zip')->unsigned()->default(0)->nullable()->change();
            $table->string('billing_country')->nullable()->change();
            $table->bigInteger('billing_tel')->unsigned()->default(0)->nullable()->change();
            $table->string('billing_email')->nullable()->change();
            $table->string('delivery_name')->nullable()->change();
            $table->string('delivery_address')->nullable()->change();
            $table->string('delivery_city')->nullable()->change();
            $table->string('delivery_state')->nullable()->change();
            $table->bigInteger('delivery_zip')->unsigned()->default(0)->nullable()->change();
            $table->string('delivery_country')->nullable()->change();
            $table->bigInteger('delivery_tel')->unsigned()->default(0)->nullable()->change();
            $table->string('merchant_param1')->nullable()->change();
            $table->string('merchant_param2')->nullable()->change();
            $table->string('merchant_param3')->nullable()->change();
            $table->string('merchant_param4')->nullable()->change();
            $table->string('merchant_param5')->nullable()->change();
            $table->string('vault')->nullable()->change();
            $table->string('offer_type')->nullable()->change();
            $table->string('offer_code')->nullable()->change();
            $table->integer('discount_value')->nullable()->change();
            $table->integer('mer_amount')->nullable()->change();
            $table->string('eci_value')->nullable()->change();
            $table->string('card_holder_name')->nullable()->change();
            $table->string('bank_receipt_no')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
