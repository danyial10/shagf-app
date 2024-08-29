<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCardsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->bigincrements('id');
            $table->string('card_no');
            $table->string('card_uuid');
            $table->string('name')->nullable();
            $table->bigInteger('pos_user_id')->unsigned()->nullable();
            $table->bigInteger('user_id')->unsigned()->nullable();

            $table->bigInteger('phone')->nullable();
            $table->string('outlet_code')->nullable();
            $table->float('balance')->nullable();
            $table->string('linked_user')->nullable();
            $table->timestamp('activated_on')->nullable();
            $table->timestamp('expiry_start')->nullable();
            $table->timestamp('expiry_end')->nullable();
            $table->enum('status', ['not_activated', 'activated', 'deactivated','blocked']);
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
        Schema::dropIfExists('cards');
    }
}
