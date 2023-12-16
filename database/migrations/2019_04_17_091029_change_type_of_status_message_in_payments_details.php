<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeTypeOfStatusMessageInPaymentsDetails extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payments_details', function (Blueprint $table) {
            $table->longText('failure_message')->change();
            $table->decimal('amount',16,2)->change();
            $table->decimal('mer_amount',16,2)->change();
            $table->decimal('discount_value',16,2)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payments_details', function (Blueprint $table) {
            //
        });
    }
}
