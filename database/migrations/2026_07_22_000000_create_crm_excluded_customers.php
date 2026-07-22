<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Customers manually excluded from every CRM number (test / internal accounts).
 * Accounts whose name or email contains "test" are excluded automatically; this
 * table is for the ones that need excluding by hand.
 */
class CreateCrmExcludedCustomers extends Migration
{
    public function up()
    {
        if (Schema::hasTable('crm_excluded_customers')) {
            return;
        }
        Schema::create('crm_excluded_customers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('customer_id')->unique();
            $table->string('name')->nullable();
            $table->string('reason')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('crm_excluded_customers');
    }
}
