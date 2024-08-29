<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RenameDoctorIdToServiceProviderIdInServiceProviderProfileTable extends Migration
{
    public function __construct()
    {
        DB::getDoctrineSchemaManager()->getDatabasePlatform()->registerDoctrineTypeMapping('enum', 'string');
    }
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            // $table->renameColumn('doctor_id', 'service_provider_id');
            // $table->bigInteger('service_provider_id')->unsigned()->change();
            
            // $table->foreign('service_provider_id')
            //     ->references('id')->on('users')
            //     ->onDelete('cascade');
                
            // $table->dropForeign('doctor_profiles_doctor_id_foreign');
        });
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
