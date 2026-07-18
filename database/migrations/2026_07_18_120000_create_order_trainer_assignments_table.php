<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateOrderTrainerAssignmentsTable extends Migration
{
    /**
     * Append-only audit of how each order's trainer was set. One row per assignment
     * event; never updated. The "current" source for an order is its latest row.
     * This survives the many later order saves (booking / reschedule / status flows)
     * that would otherwise clobber a column on the orders table.
     *
     * source: 'customer_code' | 'auto' | 'manual'
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('order_trainer_assignments')) {
            Schema::create('order_trainer_assignments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('order_id')->index();
                $table->unsignedInteger('service_provider_id')->nullable();
                $table->string('source');                       // customer_code | auto | manual
                $table->string('trainer_code')->nullable();     // the code the customer entered
                $table->unsignedInteger('assigned_by')->nullable(); // staff user id for manual
                $table->timestamps();
            });
        }
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_trainer_assignments');
    }
}
