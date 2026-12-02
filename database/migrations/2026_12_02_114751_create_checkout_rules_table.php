<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('checkout_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('platform_fee', 10, 2)->default(0);
            $table->boolean('is_platform_fee_waived')->default(true);
            $table->string('waive_off_label', 100)->nullable()->default('Waived Off');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('checkout_rules')->insert([
            'platform_fee' => 0.00,
            'is_platform_fee_waived' => true,
            'waive_off_label' => 'Waived Off',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkout_rules');
    }
};
