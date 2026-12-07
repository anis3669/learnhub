<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('course_payments', 'purchase_order_id')) {
            Schema::table('course_payments', function (Blueprint $table) {
                $table->string('purchase_order_id')->nullable()->after('payment_gateway');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('course_payments', 'purchase_order_id')) {
            Schema::table('course_payments', function (Blueprint $table) {
                $table->dropColumn('purchase_order_id');
            });
        }
    }
};
