<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->enum('type', ['pos', 'po'])->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->date('order_date')->index();
            $table->date('delivery_date')->nullable()->index();
            $table->time('delivery_time')->nullable();
            $table->enum('status', [
                'pending',
                'dikonfirmasi',
                'diproses',
                'siap',
                'diserahkan',
                'selesai',
                'dibatalkan',
            ])->default('pending')->index();
            $table->enum('payment_status', [
                'belum_dibayar',
                'dp_sebagian',
                'lunas',
                'refund',
            ])->default('belum_dibayar')->index();
            $table->text('notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('amount_due', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
