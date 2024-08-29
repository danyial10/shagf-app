<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnsInCartTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->integer('qty')->after('cake_id')->nullable();
            $table->unsignedBigInteger('cart_group_id')->after('qty')->nullable();
            $table->foreign('cart_group_id')
                ->references('id')->on('cart_group')
                ->onDelete('cascade');
            $table->longText('notes')->after('cart_group_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->dropForeign('cart_group_id');
            $table->dropColumn(['qty', 'notes']);
        });
    }
}
