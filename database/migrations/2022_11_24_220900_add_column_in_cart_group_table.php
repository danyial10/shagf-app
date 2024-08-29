<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnInCartGroupTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cart_group', function (Blueprint $table) {
            $table->enum('value_plus_card', ['yes', 'no'])->default('no')->after('promo_code_id');
            $table->enum('wallet', ['yes', 'no'])->default('no')->after('value_plus_card');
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
            $table->dropColumn(['value_plus_card', 'wallet']);
        });
    }
}
