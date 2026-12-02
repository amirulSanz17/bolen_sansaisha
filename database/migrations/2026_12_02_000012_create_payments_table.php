<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('payment_type', ['lunas', 'dp', 'pelunasan', 'refund']);
            $table->enum('payment_method', ['tunai', 'transfer', 'qris', 'lainnya']);
            $table->decimal('amount', 12, 2);
            $table->date('payment_date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
