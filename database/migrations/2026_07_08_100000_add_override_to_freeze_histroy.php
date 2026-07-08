<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddOverrideToFreezeHistroy extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('freeze_histroy', 'is_override')) {
            Schema::table('freeze_histroy', function (Blueprint $table) {
                $table->tinyInteger('is_override')->default(0)->after('action');
            });
        }
        if (!Schema::hasColumn('freeze_histroy', 'override_reason')) {
            Schema::table('freeze_histroy', function (Blueprint $table) {
                $table->string('override_reason')->nullable()->after('is_override');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach (['override_reason', 'is_override'] as $col) {
            if (Schema::hasColumn('freeze_histroy', $col)) {
                Schema::table('freeze_histroy', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
}
