<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDetailsToServiceProviderProfiles extends Migration
{
    /**
     * Extra trainer details surfaced on the Zone coverage map (sports/training
     * types, team, member count, professional license, weekly day off).
     */
    public function up()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            $table->text('sports')->nullable();      // comma-separated sport codes: S1,S2,...
            $table->string('team')->nullable();
            $table->integer('members')->nullable();
            $table->string('license')->nullable();   // 0/1 or L1/L2
            $table->string('day_off')->nullable();   // e.g. FRI
        });
    }

    public function down()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            $table->dropColumn(['sports', 'team', 'members', 'license', 'day_off']);
        });
    }
}
