<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertFieldsToCakesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cakes', function (Blueprint $table) {
            $table->integer('sessions')->nullable()->default('0');
            $table->integer('validity_days')->nullable()->default('0');
            $table->integer('buddies')->nullable()->default('0');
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
            $table->dropForeign('sessions');
            $table->dropForeign('validity_days');
            $table->dropForeign('buddies');
        });
    }
}
