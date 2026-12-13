<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DemoUserSeeder::class,
            MasterDataSeeder::class,
            OpeningBalanceSeeder::class,
            PurchaseOrderSeeder::class,
            GoodsReceiptSeeder::class,
            PurchaseInvoiceSeeder::class,
            SupplierPaymentSeeder::class,
            SalesOrderSeeder::class,
            DeliveryNoteSeeder::class,
            SalesInvoiceSeeder::class,
            CustomerPaymentSeeder::class,
            DemoScenarioSeeder::class,
        ]);
    }
}
