<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertDeliveryChargeColumnsInCountryCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('country_codes', function (Blueprint $table) {
            $table->string('delivery_base_charge')->nullable();
            $table->string('delivery_km_charge')->nullable();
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
            $table->dropColumn('delivery_base_charge');
            $table->dropColumn('delivery_km_charge');
        });
    }
}
