<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDeviceInformationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('device_informations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('type',25);
            $table->string('model_name')->nullable();
            $table->string('model_number')->nullable(); 
            $table->string('os_version')->nullable(); 
            $table->string('app_version')->nullable(); 
           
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
        Schema::dropIfExists('device_informations');
    }
}
