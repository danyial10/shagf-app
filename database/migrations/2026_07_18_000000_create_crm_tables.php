<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * CRM tables — sales ownership, follow-ups and bookings.
 * One customer, one owner: a customer is assigned to a sales rep and stays with
 * that rep through subscription and renewal. Follow-ups and bookings are logged
 * against the customer and credited to the acting rep.
 */
class CreateCrmTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('crm_sales_reps')) {
            Schema::create('crm_sales_reps', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');            // dashboard user who is the rep
                $table->string('name');
                $table->boolean('active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->index('user_id');
                $table->index('active');
            });
        }

        if (!Schema::hasTable('crm_assignments')) {
            Schema::create('crm_assignments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('customer_id')->unique();
                $table->unsignedInteger('owner_user_id');
                $table->string('source', 20)->default('auto'); // auto | manual
                $table->timestamp('assigned_at')->nullable();
                $table->timestamps();
                $table->index('owner_user_id');
            });
        }

        if (!Schema::hasTable('crm_followups')) {
            Schema::create('crm_followups', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('customer_id');
                $table->unsignedInteger('owner_user_id')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->string('type', 40)->nullable();        // New call | Follow-up
                $table->string('status', 40)->nullable();       // Booked | No answer | ...
                $table->text('note')->nullable();
                $table->date('next_follow_date')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index('customer_id');
                $table->index('created_by');
                $table->index('status');
                $table->index('next_follow_date');
            });
        }

        if (!Schema::hasTable('crm_bookings')) {
            Schema::create('crm_bookings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('customer_id');
                $table->unsignedInteger('rep_user_id');         // credited rep
                $table->date('session_date')->nullable();
                $table->string('status', 20)->default('booked');
                $table->timestamp('created_at')->nullable();
                $table->index('customer_id');
                $table->index('rep_user_id');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('crm_bookings');
        Schema::dropIfExists('crm_followups');
        Schema::dropIfExists('crm_assignments');
        Schema::dropIfExists('crm_sales_reps');
    }
}
