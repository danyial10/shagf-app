<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeCategoryIdInCakes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Schema::table('cakes', function (Blueprint $table) {
        //     $table->dropForeign('cakes_cake_category_id_foreign');
        //    // $table->bigInteger('cake_category_id')->nullable()->change();
        // });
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
