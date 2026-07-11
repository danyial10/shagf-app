<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMfInvoiceIdToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Stores the MyFatoorah InvoiceId returned when the payment invoice is created,
     * so paid-but-stuck orders can be reconciled later via getPaymentStatus(..., 'InvoiceId').
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'mf_invoice_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('mf_invoice_id')->nullable()->after('payment_link');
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
        if (Schema::hasColumn('orders', 'mf_invoice_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('mf_invoice_id');
            });
        }
    }
}
