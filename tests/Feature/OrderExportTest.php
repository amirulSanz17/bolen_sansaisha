<?php

namespace Tests\Feature;

use App\Exports\OrderTransactionsExport;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemMix;
use App\Models\Payment;
use App\Models\ProductPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class OrderExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_owner_can_download_transaction_reports(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $owner = User::factory()->owner()->create(['is_active' => true]);
        $order = Order::factory()->create(['order_date' => '2026-12-10']);
        $fileName = 'laporan-transaksi-2026-12-10-sampai-2026-12-10.xlsx';

        foreach ([$staff, $owner] as $user) {
            $this->actingAs($user)
                ->get(route('orders.export', [
                    'format' => 'xlsx',
                    'date_from' => '2026-12-10',
                    'date_to' => '2026-12-10',
                ]))
                ->assertOk()
                ->assertDownload($fileName);
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_staff_can_download_csv_and_pdf_reports(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        Order::factory()->create(['order_date' => '2026-12-10']);

        foreach (['csv', 'pdf'] as $format) {
            $this->actingAs($staff)
                ->get(route('orders.export', [
                    'format' => $format,
                    'date_from' => '2026-12-10',
                    'date_to' => '2026-12-10',
                ]))
                ->assertOk()
                ->assertDownload("laporan-transaksi-2026-12-10-sampai-2026-12-10.{$format}");
        }
    }

    public function test_csv_export_contains_transaction_item_and_payment_details_within_the_date_range(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $customer = Customer::create(['name' => 'Pelanggan Laporan']);
        $package = ProductPackage::create([
            'name' => 'Isi 5',
            'quantity' => 5,
            'allow_mix' => true,
            'mix_selling_price' => '25000.00',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $order = Order::factory()->create([
            'order_number' => 'BS-EXPORT-001',
            'user_id' => $staff->id,
            'customer_id' => $customer->id,
            'order_date' => '2026-12-10',
            'total_amount' => '25000.00',
            'amount_paid' => '5000.00',
            'amount_due' => '20000.00',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => null,
            'package_id' => $package->id,
            'product_name_snapshot' => 'Paket Campuran',
            'package_name_snapshot' => 'Isi 5',
            'package_qty_snapshot' => 5,
            'is_mix' => true,
            'quantity' => 1,
            'unit_price_snapshot' => '25000.00',
            'subtotal' => '25000.00',
        ]);
        OrderItemMix::create([
            'order_item_id' => $item->id,
            'product_id' => null,
            'product_name_snapshot' => 'Bolen Cokelat',
            'quantity' => 2,
        ]);
        OrderItemMix::create([
            'order_item_id' => $item->id,
            'product_id' => null,
            'product_name_snapshot' => 'Bolen Keju',
            'quantity' => 3,
        ]);
        Payment::factory()->create([
            'order_id' => $order->id,
            'user_id' => $staff->id,
            'payment_type' => 'dp',
            'payment_method' => 'qris',
            'amount' => '5000.00',
            'payment_date' => '2026-12-10',
        ]);
        Order::factory()->create([
            'order_number' => 'BS-OUTSIDE-001',
            'order_date' => '2026-12-11',
        ]);

        $content = Excel::raw(
            new OrderTransactionsExport('2026-12-10', '2026-12-10'),
            ExcelWriter::CSV,
        );

        $this->assertStringContainsString('BS-EXPORT-001', $content);
        $this->assertStringContainsString('Pelanggan Laporan', $content);
        $this->assertStringContainsString('Bolen Cokelat x 2', $content);
        $this->assertStringContainsString('Bolen Keju x 3', $content);
        $this->assertStringContainsString('dp | qris | 5000.00', $content);
        $this->assertStringNotContainsString('BS-OUTSIDE-001', $content);
    }

    public function test_export_requires_a_valid_inclusive_transaction_date_range(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('orders.export', [
                'format' => 'csv',
                'date_from' => '2026-12-11',
                'date_to' => '2026-12-10',
            ]))
            ->assertSessionHasErrors('date_to');

        $this->get(route('orders.export', ['format' => 'csv']))
            ->assertSessionHasErrors(['date_from', 'date_to']);
    }

    public function test_guests_cannot_download_transaction_reports(): void
    {
        $this->get(route('orders.export', [
            'format' => 'csv',
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-10',
        ]))->assertRedirect(route('login'));
    }
}
