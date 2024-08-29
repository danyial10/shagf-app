<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewFieldsInCakesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cakes', function (Blueprint $table) {
            // $table->string('type')->nullable();
            $table->unsignedBigInteger('country_code_id')->nullable();
            $table->decimal('vat', 8,2)->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('cakes', function (Blueprint $table) {
            // $table->dropColumn('type');
            $table->dropColumn('country_code_id');
            $table->dropColumn('vat');
        });
    }
}
