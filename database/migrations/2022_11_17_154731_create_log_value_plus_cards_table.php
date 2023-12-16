<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLogValuePlusCardsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('log_value_plus_cards', function (Blueprint $table) {
            $table->bigincrements('id');
            $table->string('phone');
            $table->float('purchase_value');
            $table->float('credit_value');
            $table->enum('from', ['pos', 'app']);
            $table->enum('type', ['purchase', 'add-balance']);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('log_value_plus_cards');
    }
}
