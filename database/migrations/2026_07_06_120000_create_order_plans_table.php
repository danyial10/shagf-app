<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrderPlansTable extends Migration
{
    /**
     * Package-based training plans: one row per (order, day_number).
     * The plan is written per package before booking; booked sessions map to
     * days by sequence in the trainer app and admin dashboard.
     */
    public function up()
    {
        if (!Schema::hasTable('order_plans')) {
            Schema::create('order_plans', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('order_id');
                $table->integer('day_number');
                $table->text('plan_text')->nullable();
                $table->timestamps();
                $table->index(['order_id', 'day_number']);
            });
        }

        if (!Schema::hasColumn('service_provider_slots', 'plan')) {
            Schema::table('service_provider_slots', function (Blueprint $table) {
                $table->text('plan')->nullable()->after('status');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('order_plans');

        if (Schema::hasColumn('service_provider_slots', 'plan')) {
            Schema::table('service_provider_slots', function (Blueprint $table) {
                $table->dropColumn('plan');
            });
        }
    }
}
