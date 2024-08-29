<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNewColumnPhoneInOtpLogs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('otp_logs', function (Blueprint $table) {
            $table->string('phone')->after('user_id')->nullable();
            $table->bigInteger('user_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('otp_logs', function (Blueprint $table) {
            $table->dropColumn('phone');
            $table->bigInteger('user_id')->nullable(false)->change();
        });
    }
}
