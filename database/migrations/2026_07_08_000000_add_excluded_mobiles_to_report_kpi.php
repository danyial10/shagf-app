<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExcludedMobilesToReportKpi extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('report_kpi', 'excluded_mobiles')) {
            Schema::table('report_kpi', function (Blueprint $table) {
                $table->text('excluded_mobiles')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('report_kpi', 'excluded_mobiles')) {
            Schema::table('report_kpi', function (Blueprint $table) {
                $table->dropColumn('excluded_mobiles');
            });
        }
    }
}
