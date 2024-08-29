<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddKeysToSomeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('product_item_attribute_values', function (Blueprint $table) {
            $table->foreign('product_item_attribute_id')
            ->references('id')->on('product_item_attributes')
            ->onDelete('cascade');
        });

        Schema::table('product_item_attributes', function (Blueprint $table) {
            $table->foreign('product_item_id')
            ->references('id')->on('product_items')
            ->onDelete('cascade');
        });
        Schema::table('product_addons', function (Blueprint $table) {
            $table->foreign('cake_id')
            ->references('id')->on('cakes')
            ->onDelete('cascade');
        });
        Schema::table('product_items', function (Blueprint $table) {
            $table->foreign('cake_id')
            ->references('id')->on('cakes')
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
        Schema::dropIfExists('product_item_attribute_values');
        Schema::dropIfExists('product_item_attributs');
        Schema::dropIfExists('product_items');
        Schema::dropIfExists('product_addons');
        Schema::dropIfExists('cakes');
    }
}
