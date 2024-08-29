<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertPackingChargeInCountryCodeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('country_codes', function (Blueprint $table) {
            $table->string('packing_charge')->nullable();
            $table->string('packing_charge_global')->nullable();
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
            $table->dropColumn('packing_charge');
            $table->dropColumn('packing_charge_global');
        });
    }
}
