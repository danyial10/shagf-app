<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnPaymentGatewayIdInCountryCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('country_codes', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_gateway_id')
                  ->after('sms_provider_id')
                  ->nullable();
            $table->foreign('payment_gateway_id')
                  ->references('id')
                  ->on('settings_payment_gateways')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('country_codes', function (Blueprint $table) {
            $table->dropForeign('payment_gateway_id');
        });
    }
}
