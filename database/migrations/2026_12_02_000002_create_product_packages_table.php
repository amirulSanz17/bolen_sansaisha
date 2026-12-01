<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->unsignedTinyInteger('quantity')->unique();
            $table->boolean('allow_mix')->default(false);
            $table->decimal('default_packaging_cost', 12, 2)->default(0);
            $table->decimal('default_additional_cost', 12, 2)->default(0);
            $table->decimal('mix_target_margin', 5, 4)->default(0.3000);
            $table->decimal('mix_selling_price', 12, 2)->nullable();
            $table->boolean('is_mix_manual_price')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_packages');
    }
};
