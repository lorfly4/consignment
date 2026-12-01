<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryLedger;
use App\Services\ReceiptService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Alya Pratama', 'email' => 'admin@titipin.test', 'role' => 'admin'],
            ['name' => 'Bima Saputra', 'email' => 'gudang@titipin.test', 'role' => 'gudang'],
            ['name' => 'Citra Lestari', 'email' => 'kasir@titipin.test', 'role' => 'kasir'],
            ['name' => 'Dimas Putra', 'email' => 'finance@titipin.test', 'role' => 'finance'],
            ['name' => 'Nadia Putri', 'email' => 'manager@titipin.test', 'role' => 'manager'],
            ['name' => 'Raka Wijaya', 'email' => 'purchasing@titipin.test', 'role' => 'purchasing'],
        ];
        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [...$account, 'password' => Hash::make('password')],
            );
        }

        $location = Location::firstOrCreate(['code' => 'TOKO-01'], ['name' => 'Toko Utama']);
        $suppliers = [
            ['code' => 'SUP-0001', 'name' => 'Nusa Artisan', 'contact_name' => 'Maya Putri', 'phone' => '0812-3456-7890', 'commission_type' => 'percent', 'commission_value' => 2000],
            ['code' => 'SUP-0002', 'name' => 'Ruang Pangan', 'contact_name' => 'Ardi Santoso', 'phone' => '0813-2233-4455', 'commission_type' => 'percent', 'commission_value' => 1500],
            ['code' => 'SUP-0003', 'name' => 'Karya Lokal Studio', 'contact_name' => 'Sinta Dewi', 'phone' => '0811-7788-9900', 'commission_type' => 'fixed', 'commission_value' => 5000],
        ];

        $productsData = [
            ['supplier' => 'SUP-0001', 'sku' => 'KOPI-AR-250', 'name' => 'Kopi Arabika Gayo', 'category' => 'Makanan & Minuman', 'unit' => 'pack', 'selling_price' => 85000, 'commission_type' => 'inherit', 'commission_value' => 0, 'barcode' => '8991000000011'],
            ['supplier' => 'SUP-0001', 'sku' => 'KOPI-ROB-250', 'name' => 'Kopi Robusta Temanggung', 'category' => 'Makanan & Minuman', 'unit' => 'pack', 'selling_price' => 68000, 'commission_type' => 'inherit', 'commission_value' => 0, 'barcode' => '8991000000012'],
            ['supplier' => 'SUP-0002', 'sku' => 'MADU-RAW-350', 'name' => 'Madu Hutan Murni', 'category' => 'Bahan Pangan', 'unit' => 'botol', 'selling_price' => 115000, 'commission_type' => 'inherit', 'commission_value' => 0, 'barcode' => '8991000000013'],
            ['supplier' => 'SUP-0002', 'sku' => 'GRANOLA-300', 'name' => 'Granola Kacang Lokal', 'category' => 'Makanan & Minuman', 'unit' => 'pack', 'selling_price' => 72000, 'commission_type' => 'percent', 'commission_value' => 1800, 'barcode' => '8991000000014'],
            ['supplier' => 'SUP-0003', 'sku' => 'KERAJINAN-01', 'name' => 'Cangkir Keramik Handmade', 'category' => 'Kerajinan', 'unit' => 'pcs', 'selling_price' => 145000, 'commission_type' => 'inherit', 'commission_value' => 0, 'barcode' => '8991000000015'],
            ['supplier' => 'SUP-0003', 'sku' => 'TOTEBAG-01', 'name' => 'Tote Bag Kanvas Lokal', 'category' => 'Aksesori', 'unit' => 'pcs', 'selling_price' => 95000, 'commission_type' => 'inherit', 'commission_value' => 0, 'barcode' => '8991000000016'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['code' => $supplier['code']], $supplier + ['is_active' => true]);
        }
        foreach ($productsData as $productData) {
            $supplierId = Supplier::where('code', $productData['supplier'])->value('id');
            unset($productData['supplier']);
            $product = Product::updateOrCreate(
                ['sku' => $productData['sku']],
                [...$productData, 'supplier_id' => $supplierId, 'is_active' => true],
            );
            if (! $product->inventories()->where('location_id', $location->id)->exists()) {
                app(InventoryLedger::class)->record($product->id, $location->id, 28, 'opening_balance', $product->id, User::where('role', 'admin')->value('id'), 'Saldo awal data demo');
            }
        }

        $adminId = User::where('role', 'admin')->value('id');
        if (! Receipt::exists()) {
            app(ReceiptService::class)->create([
                'supplier_id' => Supplier::where('code', 'SUP-0001')->value('id'),
                'location_id' => $location->id,
                'received_on' => today()->toDateString(),
                'notes' => 'Contoh penerimaan menunggu persetujuan',
                'items' => [[
                    'product_id' => Product::where('sku', 'KOPI-AR-250')->value('id'),
                    'quantity' => 12,
                    'condition' => 'good',
                    'unit_cost' => 60000,
                ]],
            ], $adminId);
        }

        if (! Sale::exists()) {
            $saleService = app(SaleService::class);
            foreach ([2, 1, 3, 5, 6] as $index => $productId) {
                $product = Product::find($productId);
                if (! $product) {
                    $product = Product::orderBy('id')->skip($index)->first();
                }
                if (! $product) {
                    continue;
                }
                $saleService->create([
                    'location_id' => $location->id,
                    'sold_at' => now()->subDays(4 - $index)->setTime(10 + $index, 20)->toDateTimeString(),
                    'items' => [['product_id' => $product->id, 'quantity' => 1]],
                ], $adminId);
            }
        }
    }
}
