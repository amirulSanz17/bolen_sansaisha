<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('internal_notifications');
        Schema::dropIfExists('notification_settings');

        $this->dropColumns('products', ['base_hpp']);
        $this->dropColumns('product_packages', [
            'default_packaging_cost',
            'default_additional_cost',
            'mix_target_margin',
            'is_mix_manual_price',
        ]);
        $this->dropColumns('product_prices', [
            'hpp_per_unit',
            'packaging_cost',
            'additional_cost',
            'hpp_total',
            'target_margin',
            'recommended_price',
            'is_manual_price',
        ]);
        $this->dropColumns('order_items', ['hpp_snapshot']);
        $this->dropColumns('order_item_mix', ['hpp_per_unit_snapshot']);
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'base_hpp')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->decimal('base_hpp', 12, 2)->default(0);
            });
        }

        if (Schema::hasTable('product_packages')) {
            Schema::table('product_packages', function (Blueprint $table): void {
                $table->decimal('default_packaging_cost', 12, 2)->default(0);
                $table->decimal('default_additional_cost', 12, 2)->default(0);
                $table->decimal('mix_target_margin', 5, 4)->default(0.3000);
                $table->boolean('is_mix_manual_price')->default(false);
            });
        }

        if (Schema::hasTable('product_prices')) {
            Schema::table('product_prices', function (Blueprint $table): void {
                $table->decimal('hpp_per_unit', 12, 2)->default(0);
                $table->decimal('packaging_cost', 12, 2)->default(0);
                $table->decimal('additional_cost', 12, 2)->default(0);
                $table->decimal('hpp_total', 12, 2)->default(0);
                $table->decimal('target_margin', 5, 4)->default(0.3000);
                $table->decimal('recommended_price', 12, 2)->default(0);
                $table->boolean('is_manual_price')->default(false);
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->decimal('hpp_snapshot', 12, 2)->default(0);
            });
        }

        if (Schema::hasTable('order_item_mix')) {
            Schema::table('order_item_mix', function (Blueprint $table): void {
                $table->decimal('hpp_per_unit_snapshot', 12, 2)->default(0);
            });
        }

        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100)->unique();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('description');
                $table->date('expense_date')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['expense_category_id', 'expense_date']);
            });
        }

        if (! Schema::hasTable('internal_notifications')) {
            Schema::create('internal_notifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->string('event_key', 191);
                $table->string('event_type', 64);
                $table->string('title');
                $table->text('summary');
                $table->string('priority', 20)->default('normal');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'event_key']);
                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('notification_settings')) {
            Schema::create('notification_settings', function (Blueprint $table): void {
                $table->id();
                $table->json('triggers');
                $table->string('priority_mode', 20)->default('mixed');
                $table->json('recipient_roles');
                $table->unsignedTinyInteger('due_soon_hours')->default(1);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropColumns(string $tableName, array $columns): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn($tableName, $column)
        ));

        if ($existingColumns !== []) {
            Schema::table($tableName, function (Blueprint $table) use ($existingColumns): void {
                $table->dropColumn($existingColumns);
            });
        }
    }
};
