<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertStoreIdInCartGroupTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cart_group', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id')->after('user_id')->nullable();
            $table->foreign('store_id')
                ->references('id')->on('branches')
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
        Schema::table('cart_group', function (Blueprint $table) {
            $table->dropForeign('store_id');
        });
    }
}
