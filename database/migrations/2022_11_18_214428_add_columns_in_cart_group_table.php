<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnsInCartGroupTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cart_group', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_code_id')->after('user_id')->nullable();
            $table->foreign('promo_code_id')
                ->references('id')->on('promo_codes')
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
            $table->dropForeign('promo_code_id');
        });
    }
}
