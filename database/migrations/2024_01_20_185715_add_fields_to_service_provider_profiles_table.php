<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddFieldsToServiceProviderProfilesTable extends Migration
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
            $table->enum('gender', ['male', 'female', 'others'])->default('male');
            $table->string('photo')->nullable();
            $table->string('govt_id')->nullable();
            $table->date('dob')->nullable();
            
            $table->unsignedInteger('country_code_id')->nullable();
            $table->foreign('country_code_id')
                ->references('id')->on('country_codes')
                ->onDelete('cascade');
            
            $table->enum('category', ['platinum', 'gold', 'silver'])->default('platinum')->nullable();
            $table->longText('address')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            $table->dropColumn('gender');
            $table->dropColumn('photo');
            $table->dropColumn('govt_id');
            $table->dropColumn('dob');
            $table->dropColumn('country_code_id');
            $table->dropColumn('category');
            $table->dropColumn('address');
        });
    }
}
