<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateFBCardPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('f_b_card_payments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('order_id');
            $table->string('order_number');
            $table->string('pg_me_trn_ref_no');
            $table->string('auth_n_status');
            $table->string('auth_z_status');
            $table->string('capture_status');
            $table->string('rrn');
            $table->string('auth_z_code');
            $table->string('response_code');
            $table->string('trans_req_date');
            $table->string('status_code');
            $table->string('status_desc');
            $table->string('pg_ref_cancel_req_id');
            $table->string('trn_amt');
            $table->string('re_fund_amt');       
            $table->string('payment_status');
            $table->string('pg_me_trn_ref_no')->nullable()->change();
            $table->string('auth_n_status')->nullable()->change();
            $table->string('auth_z_status')->nullable()->change();
            $table->string('capture_status')->nullable()->change();
            $table->string('rrn')->nullable()->change();
            $table->string('auth_z_code')->nullable()->change();
            $table->string('response_code')->nullable()->change();
            $table->string('trans_req_date')->nullable()->change();
            $table->string('status_code')->nullable()->change();
            $table->string('status_desc')->nullable()->change();
            $table->string('pg_ref_cancel_req_id')->nullable()->change();
            $table->string('re_fund_amt')->nullable()->change();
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
        Schema::dropIfExists('f_b_card_payments');
    }
}
