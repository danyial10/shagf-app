<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeCategoryIdInCakes1 extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Schema::table('cakes', function (Blueprint $table) {
        //     $table->dropForeign(['cake_category_id']);
        // });

        // DB::statement('ALTER TABLE `cakes`
        // DROP FOREIGN KEY `cake_category_id`');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Schema::table('cakes', function (Blueprint $table) {
        //     //
        // });
    }
}
