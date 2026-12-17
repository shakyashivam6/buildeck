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
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('placement', 30)->default('hero')->index();
            $table->string('title', 200);
            $table->string('subtitle', 255)->nullable();
            $table->string('cta_text', 80)->nullable();
            $table->string('image')->nullable();
            $table->json('highlights')->nullable();
            $table->string('action_type', 30)->default('none');
            $table->string('action_target', 255)->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
