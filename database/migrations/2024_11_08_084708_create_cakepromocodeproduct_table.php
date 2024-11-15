<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCakepromocodeproductTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cakepromocodeproduct', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('promo_code_id');
            $table->unsignedBigInteger('cake_id');
            $table->unique(['promo_code_id', 'cake_id']); // Composite unique index
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cakepromocodeproduct');
    }
}
