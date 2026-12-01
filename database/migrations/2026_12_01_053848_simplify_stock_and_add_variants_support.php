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
        // 1. Make products.base_uom_id nullable so onboarding does not require Base UOM
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('base_uom_id')->nullable()->change();
        });

        // 2. Allow multiple variants/packs per UOM on master products & add variant_label
        Schema::table('product_uom_prices', function (Blueprint $table) {
            $table->index('product_id', 'product_uom_prices_product_id_idx');
            $table->dropUnique(['product_id', 'uom_id']);
            $table->string('variant_label', 120)->nullable()->after('uom_id');
        });

        // 3. Allow multiple variants/packs per UOM on vendor products & link to master variant
        Schema::table('vendor_product_uoms', function (Blueprint $table) {
            $table->index('vendor_product_id', 'vendor_product_uoms_vp_id_idx');
            $table->dropUnique(['vendor_product_id', 'uom_id']);
            $table->foreignId('product_uom_price_id')
                ->nullable()
                ->after('vendor_product_id')
                ->constrained('product_uom_prices')
                ->nullOnDelete();
            $table->string('variant_label', 120)->nullable()->after('uom_id');
        });

        // 4. Track exact selected variant in cart_items
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('product_uom_price_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_uom_prices')
                ->nullOnDelete();
            $table->foreignId('vendor_product_uom_id')
                ->nullable()
                ->after('product_uom_price_id')
                ->constrained('vendor_product_uoms')
                ->nullOnDelete();
            $table->string('variant_label', 120)->nullable()->after('uom_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_product_uom_id');
            $table->dropConstrainedForeignId('product_uom_price_id');
            $table->dropColumn('variant_label');
        });

        Schema::table('vendor_product_uoms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_uom_price_id');
            $table->dropColumn('variant_label');
            $table->unique(['vendor_product_id', 'uom_id']);
            $table->dropIndex('vendor_product_uoms_vp_id_idx');
        });

        Schema::table('product_uom_prices', function (Blueprint $table) {
            $table->dropColumn('variant_label');
            $table->unique(['product_id', 'uom_id']);
            $table->dropIndex('product_uom_prices_product_id_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('base_uom_id')->nullable(false)->change();
        });
    }
};
