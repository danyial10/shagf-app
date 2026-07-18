<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAssignmentSourceToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Tracks HOW an order's trainer was assigned so the admin dashboard can show it:
     *   - 'customer_code' : the customer picked the trainer (entered a trainer code)
     *   - 'auto'          : the zone-based auto-assignment picked the trainer
     *   - 'manual'        : a staff member reassigned via the admin panel
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'assignment_source')) {
                $table->string('assignment_source')->nullable()->after('service_provider_id');
            }
            if (!Schema::hasColumn('orders', 'assignment_trainer_code')) {
                $table->string('assignment_trainer_code')->nullable()->after('assignment_source');
            }
            if (!Schema::hasColumn('orders', 'assigned_by')) {
                $table->unsignedInteger('assigned_by')->nullable()->after('assignment_trainer_code');
            }
            if (!Schema::hasColumn('orders', 'trainer_assigned_at')) {
                $table->timestamp('trainer_assigned_at')->nullable()->after('assigned_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['assignment_source', 'assignment_trainer_code', 'assigned_by', 'trainer_assigned_at'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
