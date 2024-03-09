<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertAddressIdInServiceProviderSlotTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_provider_slots', function (Blueprint $table) {
            $table->bigInteger('address_id')->unsigned()->nullable();
            $table->foreign('address_id')
                ->references('id')->on('user_addresses')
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
        Schema::table('service_provider_slots', function (Blueprint $table) {
            $table->dropColumn('address_id');
        });
    }
}
