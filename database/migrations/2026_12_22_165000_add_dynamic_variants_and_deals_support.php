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
        Schema::table('products', function (Blueprint $table) {
            $table->json('variant_attributes_schema')->nullable()->after('specifications');
            $table->boolean('is_deal_of_week')->default(false)->after('is_featured');
            $table->unsignedInteger('deal_sort_order')->default(0)->after('is_deal_of_week');
            $table->string('tax_label', 40)->default('Incl GST')->after('deal_sort_order');
            $table->json('highlight_tags')->nullable()->after('tax_label');
        });

        Schema::table('product_uom_prices', function (Blueprint $table) {
            $table->json('variant_attributes')->nullable()->after('variant_label');
            $table->string('variant_image')->nullable()->after('variant_attributes');
            $table->string('variant_sku', 100)->nullable()->after('variant_image');
            $table->unsignedInteger('sort_order')->default(0)->after('variant_sku');
            $table->decimal('bulk_min_qty', 10, 2)->nullable()->after('bulk_discount_price');
        });

        Schema::table('vendor_product_uoms', function (Blueprint $table) {
            $table->decimal('stock', 12, 2)->nullable()->after('mrp');
            $table->decimal('bulk_discount_price', 12, 2)->nullable()->after('stock');
            $table->decimal('bulk_min_qty', 10, 2)->nullable()->after('bulk_discount_price');
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->string('delivery_eta_text', 40)->nullable()->default('60 Mins')->after('basic_delivery_charge');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropColumn('delivery_eta_text');
        });

        Schema::table('vendor_product_uoms', function (Blueprint $table) {
            $table->dropColumn(['stock', 'bulk_discount_price', 'bulk_min_qty']);
        });

        Schema::table('product_uom_prices', function (Blueprint $table) {
            $table->dropColumn(['variant_attributes', 'variant_image', 'variant_sku', 'sort_order', 'bulk_min_qty']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['variant_attributes_schema', 'is_deal_of_week', 'deal_sort_order', 'tax_label', 'highlight_tags']);
        });
    }
};
