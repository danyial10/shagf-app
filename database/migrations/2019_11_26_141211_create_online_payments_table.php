<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOnlinePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('online_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('order_id')->unsigned();
            $table->string('razor_order_id');
            $table->string('razor_payment_id')->nullable();
            $table->string('razor_signature')->nullable();

            $table->string('status')->nullable();
            $table->string('entity')->nullable();
            $table->decimal('amount', 16, 2);
            $table->string('currency');
            $table->string('invoice_id')->nullable();
            $table->string('international')->nullable();
            $table->string('method')->nullable();
            $table->decimal('amount_refunded',16,2)->nullable();
            $table->string('refund_status')->nullable();
            $table->string('captured')->nullable();
            $table->text('description')->nullable();
            $table->string('card_id')->nullable();
            $table->string('bank')->nullable();
            $table->string('wallet')->nullable();
            $table->string('vpa')->nullable();
            $table->string('email')->nullable();
            $table->string('contact')->nullable();
            $table->string('notes')->nullable();
            $table->decimal('fee', 16, 2);
            $table->decimal('tax', 16, 2);
            $table->string('error_code')->nullable();

            $table->string('error_description')->nullable();
            $table->timestamp('razor_created_at')->nullable();
            $table->string('payment_status');
           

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
        Schema::dropIfExists('online_payments');
    }
}
