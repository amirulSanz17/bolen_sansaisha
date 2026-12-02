<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductPackage;
use App\Models\User;
use Database\Seeders\ExpenseCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_and_correct_expenses_with_audit_history(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $category = ExpenseCategory::factory()->create();
        $expense = Expense::factory()->for($category, 'category')->create([
            'user_id' => $owner->id,
            'amount' => '100.00',
            'description' => 'Pembelian bahan',
            'expense_date' => '2026-03-10',
        ]);

        $this->actingAs($owner)->put(route('owner.expenses.update', $expense), [
            'expense_category_id' => $category->id,
            'amount' => '150.00',
            'description' => 'Pembelian bahan produksi',
            'expense_date' => '2026-03-11',
            'notes' => 'Koreksi jumlah',
        ])->assertRedirect(route('owner.expenses.index'));

        $expense->refresh();
        $this->assertSame('150.00', $expense->amount);
        $this->assertSame('Pembelian bahan produksi', $expense->description);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expense.updated',
            'subject_type' => Expense::class,
            'subject_id' => $expense->id,
        ]);

        $this->actingAs($owner)->post(route('owner.expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => '75.50',
            'description' => 'Pembelian kemasan',
            'expense_date' => '2026-03-12',
            'notes' => '',
        ])->assertRedirect(route('owner.expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'expense_category_id' => $category->id,
            'user_id' => $owner->id,
            'amount' => '75.50',
            'description' => 'Pembelian kemasan',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expense.created',
            'subject_type' => Expense::class,
        ]);
    }

    public function test_owner_can_create_and_deactivate_categories_without_removing_history(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)->post(route('owner.expense-categories.store'), [
            'name' => 'Perawatan',
            'sort_order' => 7,
        ])->assertRedirect(route('owner.expenses.index'));

        $category = ExpenseCategory::query()->where('name', 'Perawatan')->firstOrFail();
        $expense = Expense::factory()->for($category, 'category')->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->put(route('owner.expense-categories.update', $category), [
            'name' => 'Perawatan alat',
            'is_active' => false,
            'sort_order' => 7,
        ])->assertRedirect(route('owner.expenses.index'));

        $this->assertDatabaseHas('expense_categories', [
            'id' => $category->id,
            'name' => 'Perawatan alat',
            'is_active' => false,
        ]);
        $this->assertModelExists($expense->refresh());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expense_category.updated',
            'subject_id' => $category->id,
        ]);
    }

    public function test_inactive_categories_and_nonpositive_amounts_are_rejected_without_writes(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $category = ExpenseCategory::factory()->create(['is_active' => false]);

        $this->actingAs($owner)->post(route('owner.expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => '0',
            'description' => 'Biaya',
            'expense_date' => '2026-03-10',
        ])->assertSessionHasErrors([
            'expense_category_id' => 'Kategori pengeluaran tidak aktif atau tidak tersedia.',
            'amount' => 'Nominal pengeluaran harus lebih dari nol.',
        ]);

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_staff_cannot_view_or_create_owner_financial_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('owner.expenses.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('owner.reports.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('owner.expenses.store'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_custom_report_calculates_revenue_hpp_profit_expenses_and_current_receivables(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $category = ExpenseCategory::factory()->create(['name' => 'Bahan Baku']);
        $deliveredOrder = Order::factory()->create([
            'user_id' => $owner->id,
            'status' => 'selesai',
            'total_amount' => '500.00',
            'amount_paid' => '350.00',
            'amount_due' => '150.00',
            'payment_status' => 'dp_sebagian',
        ]);
        $deliveredOrder->delivery()->create([
            'delivery_method' => 'pickup',
            'delivery_status' => 'selesai',
            'delivered_at' => '2026-03-10 10:00:00',
        ]);

        $package = ProductPackage::query()->create([
            'name' => 'Isi 5',
            'quantity' => 5,
            'allow_mix' => false,
            'default_packaging_cost' => 0,
            'default_additional_cost' => 0,
            'mix_target_margin' => 0.3000,
            'mix_selling_price' => null,
            'is_mix_manual_price' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        OrderItem::query()->create([
            'order_id' => $deliveredOrder->id,
            'package_id' => $package->id,
            'product_name_snapshot' => 'Bolen cokelat',
            'package_name_snapshot' => 'Isi 5',
            'package_qty_snapshot' => 5,
            'is_mix' => false,
            'quantity' => 2,
            'unit_price_snapshot' => '250.00',
            'hpp_snapshot' => '100.00',
            'subtotal' => '500.00',
        ]);

        Payment::factory()->for($deliveredOrder)->create([
            'user_id' => $owner->id,
            'payment_type' => 'dp',
            'amount' => '400.00',
            'payment_date' => '2026-03-10',
        ]);
        Payment::factory()->for($deliveredOrder)->create([
            'user_id' => $owner->id,
            'payment_type' => 'refund',
            'amount' => '50.00',
            'payment_date' => '2026-03-11',
        ]);

        Expense::factory()->for($category, 'category')->create([
            'user_id' => $owner->id,
            'amount' => '75.00',
            'description' => 'Bahan produksi',
            'expense_date' => '2026-03-12',
        ]);
        Expense::factory()->for($category, 'category')->create([
            'user_id' => $owner->id,
            'amount' => '500.00',
            'description' => 'Di luar periode',
            'expense_date' => '2026-04-01',
        ]);

        $outsideOrder = Order::factory()->create([
            'user_id' => $owner->id,
            'total_amount' => '900.00',
            'amount_paid' => '900.00',
            'amount_due' => '0.00',
            'payment_status' => 'lunas',
        ]);
        $outsideOrder->delivery()->create([
            'delivery_method' => 'pickup',
            'delivery_status' => 'selesai',
            'delivered_at' => '2026-04-01 10:00:00',
        ]);

        Order::factory()->create([
            'user_id' => $owner->id,
            'total_amount' => '100.00',
            'amount_due' => '100.00',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->get(route('owner.reports.index', [
                'period' => 'custom',
                'start_date' => '2026-03-01',
                'end_date' => '2026-03-31',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Owner/Reports/Index')
                ->where('summary.revenue', 500)
                ->where('summary.deliveredOrderCount', 1)
                ->where('summary.costOfGoods', 200)
                ->where('summary.grossProfit', 300)
                ->where('summary.receivedPayments', 400)
                ->where('summary.refundedPayments', 50)
                ->where('summary.netPayments', 350)
                ->where('summary.currentReceivables', 250)
                ->where('summary.operatingExpenses', 75)
                ->where('summary.estimatedOperatingProfit', 225)
                ->where('expenseCategories.0.name', 'Bahan Baku')
                ->where('expenseCategories.0.total', 75)
                ->where('periodStart', '2026-03-01')
                ->where('periodEnd', '2026-03-31')
            );
    }

    public static function reportPeriods(): array
    {
        return [
            'daily' => ['daily', '2026-03-04', '2026-03-04', '2026-03-04'],
            'weekly' => ['weekly', '2026-03-04', '2026-03-02', '2026-03-08'],
            'monthly' => ['monthly', '2026-03-04', '2026-03-01', '2026-03-31'],
            'yearly' => ['yearly', '2026-03-04', '2026-01-01', '2026-12-31'],
        ];
    }

    #[DataProvider('reportPeriods')]
    public function test_report_periods_use_the_expected_date_boundaries(
        string $period,
        string $date,
        string $expectedStart,
        string $expectedEnd
    ): void {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->get(route('owner.reports.index', ['period' => $period, 'date' => $date]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periodStart', $expectedStart)
                ->where('periodEnd', $expectedEnd)
            );
    }

    public function test_expense_category_seeder_is_idempotent(): void
    {
        $this->seed(ExpenseCategorySeeder::class);
        $this->seed(ExpenseCategorySeeder::class);

        $this->assertDatabaseCount('expense_categories', 6);
        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Bahan Baku',
            'is_active' => true,
        ]);
    }
}
