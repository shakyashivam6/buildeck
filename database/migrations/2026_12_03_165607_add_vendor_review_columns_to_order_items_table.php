<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('vendor_status', 30)->default('pending_review')->after('vendor_delivery_charge')->index();
            $table->timestamp('vendor_reviewed_at')->nullable()->after('vendor_status');
            $table->string('vendor_rejection_reason', 255)->nullable()->after('vendor_reviewed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['vendor_status']);
            $table->dropColumn([
                'vendor_status',
                'vendor_reviewed_at',
                'vendor_rejection_reason',
            ]);
        });
    }
};
