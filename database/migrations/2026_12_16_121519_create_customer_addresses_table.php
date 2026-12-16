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
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->text('address');
            $table->string('landmark', 255)->nullable();
            $table->string('pincode', 10);
            $table->string('state', 100);
            $table->string('city', 100);
            $table->decimal('lat', 10, 7);
            $table->decimal('long', 10, 7);
            $table->boolean('is_selected')->default(false);
            $table->timestamps();

            $table->index(['customer_id', 'is_selected']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
