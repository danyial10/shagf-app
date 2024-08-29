<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnSmsProviderIdInCountryCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('country_codes', function (Blueprint $table) {
            $table->unsignedInteger('sms_provider_id')->after('id')->nullable();
            $table->foreign('sms_provider_id')
                ->references('id')
                ->on('settings_sms_providers')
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
            $table->dropForeign('sms_provider_id');
        });
    }
}
