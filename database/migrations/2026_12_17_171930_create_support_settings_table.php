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
        Schema::create('support_settings', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150)->default('Need Help?');
            $table->string('subtitle', 255)->default('Our support team is here to help you');
            $table->string('phone', 30)->default('+91XXXXXXXXXX');
            $table->string('whatsapp', 30)->default('+91XXXXXXXXXX');
            $table->string('email', 150)->default('support@buildeck.in');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_settings');
    }
};
