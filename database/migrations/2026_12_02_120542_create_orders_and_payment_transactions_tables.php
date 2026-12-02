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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('items_subtotal', 12, 2)->default(0.00);
            $table->decimal('delivery_charge_total', 12, 2)->default(0.00);
            $table->decimal('platform_fee', 10, 2)->default(0.00);
            $table->boolean('is_platform_fee_waived')->default(true);
            $table->decimal('payable_platform_fee', 10, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);
            $table->text('delivery_address');
            $table->decimal('delivery_lat', 10, 8);
            $table->decimal('delivery_long', 11, 8);
            $table->string('delivery_mobile', 20);
            $table->string('delivery_alternate_mobile', 20)->nullable();
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'cancelled'])->default('pending');
            $table->enum('order_status', ['pending_payment', 'confirmed', 'cancelled'])->default('pending_payment');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('uom_id')->nullable()->constrained('units_of_measure')->nullOnDelete();
            $table->string('variant_label', 150)->nullable();
            $table->string('purchase_type', 20)->default('package');
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->decimal('vendor_delivery_charge', 10, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('gateway', 40)->default('cashfree');
            $table->string('cf_order_id', 100)->nullable()->index();
            $table->string('payment_session_id', 255)->nullable();
            $table->text('redirect_url')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->enum('status', ['initiated', 'pending', 'success', 'failed'])->default('initiated');
            $table->json('raw_request')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
