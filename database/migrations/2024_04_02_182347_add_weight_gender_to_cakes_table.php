<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddWeightGenderToCakesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cakes', function (Blueprint $table) {
            // Add weight column with default value 0
            $table->integer('weight')->default(0);

            // Add gender column with default value 'male'
            $table->enum('gender', ['male', 'female'])->default('male');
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
            // Drop weight column
            $table->dropColumn('weight');

            // Drop gender column
            $table->dropColumn('gender');
        });
    }
}
