<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InsertFieldsToUserProfilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Schema::table('user_profiles', function (Blueprint $table) {
        //     $table->string('govt_id')->nullable()->after('gender');
        //     $table->unsignedBigInteger('city_id')->after('gender')->nullable();
        //     $table->foreign('city_id')
        //         ->references('id')->on('cities')
        //         ->onDelete('cascade');
        // });
            
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn(['govt_id']);
            $table->dropColumn(['city_id']);
        });
    }
}
