<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddFreezeCyclesToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'freeze_cycles')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedInteger('freeze_cycles')->default(0)->after('freeze_used_days');
            });
        }

        // Clean up legacy garbage left by the old `= 'NULL'` bug: any order that is
        // NOT currently frozen gets its freeze dates cleared so the dashboard shows
        // "-" instead of a stale start date / '0000-00-00' / the literal 'NULL'.
        // Currently-frozen orders (freeze_session_status = 'freeze') are left fully
        // untouched — no date change and no freeze_cycles backfill.
        DB::table('orders')
            ->where(function ($q) {
                $q->whereNull('freeze_session_status')->orWhere('freeze_session_status', '<>', 'freeze');
            })
            ->update(['freeze_start_date' => null, 'freeze_end_date' => null]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('orders', 'freeze_cycles')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('freeze_cycles');
            });
        }
    }
}
