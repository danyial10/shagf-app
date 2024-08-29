<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTranslationArToLanguagesTranslationsTable extends Migration
{
    public function up()
    {
        Schema::table('languages_translations', function (Blueprint $table) {
            $table->longText('translation_ar')->nullable();
        });
    }

    public function down()
    {
        Schema::table('languages_translations', function (Blueprint $table) {
            $table->dropColumn('translation_ar');
        });
    }
}
