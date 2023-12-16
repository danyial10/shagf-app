<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddStatusTocardTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        \DB::statement("ALTER TABLE `cards` CHANGE `status` `status` ENUM('not_activated','activated','deactivated','blocked','payment-pending')CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");    


    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
