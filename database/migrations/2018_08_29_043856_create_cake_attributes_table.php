<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCakeAttributesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cake_attributes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->Integer('qty');
            $table->decimal('price', 12, 2)->nullable();
            $table->bigInteger('cake_id')->unsigned();
            $table->foreign('cake_id')
            ->references('id')->on('cakes')
            ->onDelete('cascade');
            $table->softDeletes();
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
        Schema::dropIfExists('cake_attributes');
    }
}
