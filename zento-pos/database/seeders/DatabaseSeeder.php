<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DealerService;
use App\Services\SaleService;
use App\Services\SettingsRepository;
use App\Services\StockService;
use App\Services\TransferService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect(['owner' => 'Owner', 'manager' => 'Manager', 'supervisor' => 'Supervisor', 'cashier' => 'Cashier'])
            ->map(fn ($name, $slug) => Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name]));

        $accra = Branch::query()->create([
            'name' => 'Accra Main',
            'code' => 'ACC',
            'address' => 'Oxford Street, Osu, Accra',
            'phone' => '0302000111',
            'is_active' => true,
        ]);
        $kumasi = Branch::query()->create([
            'name' => 'Kumasi Central',
            'code' => 'KMS',
            'address' => 'Adum, Kumasi',
            'phone' => '0322000222',
            'is_active' => true,
        ]);

        $owner = User::query()->create([
            'name' => 'Ama Mensah',
            'email' => 'owner@zentopos.test',
            'password' => 'password',
            'role_id' => $roles['owner']->id,
            'phone' => '0244000001',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $manager = User::query()->create([
            'name' => 'Kwame Boateng',
            'email' => 'manager@zentopos.test',
            'password' => 'password',
            'role_id' => $roles['manager']->id,
            'branch_id' => $accra->id,
            'phone' => '0244000002',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $cashier = User::query()->create([
            'name' => 'Abena Owusu',
            'email' => 'cashier@zentopos.test',
            'password' => 'password',
            'role_id' => $roles['cashier']->id,
            'branch_id' => $accra->id,
            'phone' => '0244000003',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        User::query()->create([
            'name' => 'Yaw Mensah',
            'email' => 'kumasi@zentopos.test',
            'password' => 'password',
            'role_id' => $roles['cashier']->id,
            'branch_id' => $kumasi->id,
            'phone' => '0244000004',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        app(SettingsRepository::class)->setMany([
            'business_name' => '1 Baron Phones',
            'business_address' => 'Oxford Street, Osu, Accra',
            'business_phone' => '0302000111',
            'receipt_footer' => 'Thank you for shopping at 1 Baron Phones. Phones carry their IMEI on this receipt.',
            'currency_code' => 'GHS',
            'currency_symbol' => 'GH₵',
            'tax_enabled' => '0',
            'tax_rate' => '0',
            'receipt_paper' => '80mm',
            'payment_methods' => ['cash', 'momo', 'card'],
        ]);

        $phones = Category::query()->create(['name' => 'Phones', 'slug' => 'phones']);
        $accessories = Category::query()->create(['name' => 'Accessories', 'slug' => 'accessories']);
        $samsung = Brand::query()->create(['name' => 'Samsung']);
        $apple = Brand::query()->create(['name' => 'Apple']);
        $tecno = Brand::query()->create(['name' => 'Tecno']);
        $supplier = Supplier::query()->create(['name' => 'Ring Road Wholesale', 'phone' => '0201112233', 'address' => 'Ring Road, Accra']);

        $catalog = [
            ['sku' => 'PHN-A15', 'name' => 'Galaxy A15', 'model' => 'A15', 'brand_id' => $samsung->id, 'category_id' => $phones->id, 'cost' => 1800, 'price' => 2200, 'type' => 'imei', 'reorder' => 2],
            ['sku' => 'PHN-IP13', 'name' => 'iPhone 13', 'model' => '13', 'brand_id' => $apple->id, 'category_id' => $phones->id, 'cost' => 3500, 'price' => 4200, 'type' => 'imei', 'reorder' => 1],
            ['sku' => 'PHN-SP20', 'name' => 'Tecno Spark 20', 'model' => 'Spark 20', 'brand_id' => $tecno->id, 'category_id' => $phones->id, 'cost' => 900, 'price' => 1150, 'type' => 'imei', 'reorder' => 2],
            ['sku' => 'ACC-CABLE', 'name' => 'USB-C Cable', 'model' => '1m', 'brand_id' => null, 'category_id' => $accessories->id, 'cost' => 15, 'price' => 35, 'type' => 'quantity', 'reorder' => 5],
            ['sku' => 'ACC-CASE', 'name' => 'Silicone Phone Case', 'model' => 'Universal', 'brand_id' => null, 'category_id' => $accessories->id, 'cost' => 20, 'price' => 50, 'type' => 'quantity', 'reorder' => 5],
            ['sku' => 'ACC-BUDS', 'name' => 'Wired Earphones', 'model' => 'Bass', 'brand_id' => null, 'category_id' => $accessories->id, 'cost' => 40, 'price' => 80, 'type' => 'quantity', 'reorder' => 4],
        ];

        $products = collect($catalog)->mapWithKeys(function ($row) {
            $product = Product::query()->create([
                'category_id' => $row['category_id'],
                'brand_id' => $row['brand_id'],
                'name' => $row['name'],
                'model' => $row['model'],
                'sku' => $row['sku'],
                'barcode' => $row['sku'],
                'cost_price' => $row['cost'],
                'selling_price' => $row['price'],
                'reorder_level' => $row['reorder'],
                'track_type' => $row['type'],
                'is_active' => true,
            ]);

            return [$row['sku'] => $product];
        });

        $stock = app(StockService::class);
        $imei = 350110000000001;

        $receivePhones = function (Product $product, Branch $branch, int $count) use ($stock, $owner, $supplier, &$imei) {
            $numbers = [];
            for ($i = 0; $i < $count; $i++) {
                $numbers[] = (string) $imei;
                $imei++;
            }
            $stock->receiveImeis($product, $branch->id, $numbers, (float) $product->cost_price, $owner, null, $supplier->id, now()->subDays(10));
        };

        $receivePhones($products['PHN-A15'], $accra, 4);
        $receivePhones($products['PHN-A15'], $kumasi, 2);
        $receivePhones($products['PHN-IP13'], $accra, 2);
        $receivePhones($products['PHN-SP20'], $accra, 3);
        $receivePhones($products['PHN-SP20'], $kumasi, 2);
        $stock->receiveQuantity($products['ACC-CABLE'], $accra->id, 30, 15, $owner);
        $stock->receiveQuantity($products['ACC-CABLE'], $kumasi->id, 12, 15, $owner);
        $stock->receiveQuantity($products['ACC-CASE'], $accra->id, 20, 20, $owner);
        $stock->receiveQuantity($products['ACC-CASE'], $kumasi->id, 10, 20, $owner);
        $stock->receiveQuantity($products['ACC-BUDS'], $accra->id, 15, 40, $owner);
        $stock->receiveQuantity($products['ACC-BUDS'], $kumasi->id, 8, 40, $owner);

        $ama = Customer::query()->create(['branch_id' => $accra->id, 'name' => 'Akosua Darko', 'phone' => '0244111222']);
        Customer::query()->create(['branch_id' => $kumasi->id, 'name' => 'Kojo Asare', 'phone' => '0203334455']);

        $sales = app(SaleService::class);
        $sellPhone = function (Product $product, Branch $branch, User $user, $when) use ($sales) {
            $unit = ProductUnit::query()
                ->where('product_id', $product->id)
                ->where('branch_id', $branch->id)
                ->where('status', 'in_stock')
                ->first();

            $sales->checkout($user, $branch->id, [
                'items' => [[
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'qty' => 1,
                    'unit_price' => (float) $product->selling_price,
                    'discount' => 0,
                ]],
                'order_discount' => 0,
                'payment_method' => 'momo',
                'sold_at' => $when,
            ]);
        };

        foreach (range(6, 1) as $daysAgo) {
            $when = now()->subDays($daysAgo)->setTime(10 + $daysAgo, 15);
            $sales->checkout($cashier, $accra->id, [
                'items' => [[
                    'product_id' => $products['ACC-CABLE']->id,
                    'qty' => 2,
                    'unit_price' => 35,
                    'discount' => 0,
                ]],
                'payment_method' => 'cash',
                'tendered' => 70,
                'sold_at' => $when,
            ]);
        }

        $sellPhone($products['PHN-A15'], $accra, $cashier, now()->subDays(5)->setTime(14, 0));
        $sellPhone($products['PHN-A15'], $accra, $manager, now()->subDays(2)->setTime(16, 30));
        $sellPhone($products['PHN-IP13'], $accra, $manager, now()->subDays(1)->setTime(12, 10));
        $sellPhone($products['PHN-SP20'], $kumasi, $owner, now()->subDay()->setTime(15, 0));

        $sales->checkout($cashier, $accra->id, [
            'customer_id' => $ama->id,
            'items' => [[
                'product_id' => $products['ACC-CASE']->id,
                'qty' => 1,
                'unit_price' => 50,
                'discount' => 0,
            ]],
            'payment_method' => 'cash',
            'tendered' => 20,
            'sold_at' => now()->subHours(3),
        ]);

        $kofi = Dealer::query()->create([
            'branch_id' => $accra->id,
            'name' => 'Kofi Mensah',
            'shop_name' => 'Kofi Phones',
            'location' => 'Kaneshie',
            'phone' => '0244555666',
            'is_active' => true,
        ]);
        Dealer::query()->create([
            'branch_id' => $kumasi->id,
            'name' => 'Adwoa Boateng',
            'shop_name' => 'Adwoa Mobile',
            'location' => 'Kejetia',
            'phone' => '0207778899',
            'is_active' => true,
        ]);

        $dealerUnit = ProductUnit::query()
            ->where('product_id', $products['PHN-SP20']->id)
            ->where('branch_id', $accra->id)
            ->where('status', 'in_stock')
            ->first();

        app(DealerService::class)->supply($kofi, $manager, [[
            'product_unit_id' => $dealerUnit->id,
            'agreed_price' => 1100,
        ]], 'Consignment, pay within two weeks.');

        $categories = collect(['Rent', 'Transport', 'Salary', 'Data', 'Utilities', 'Airtime', 'Miscellaneous'])
            ->mapWithKeys(fn ($name) => [$name => ExpenseCategory::query()->create(['name' => $name])]);

        foreach (range(4, 1) as $weeksAgo) {
            Expense::query()->create([
                'branch_id' => $accra->id,
                'expense_category_id' => $categories['Transport']->id,
                'user_id' => $manager->id,
                'amount' => 120,
                'spent_on' => now()->startOfWeek()->subWeeks($weeksAgo)->addDays(1)->toDateString(),
                'note' => 'Dispatch to customers',
            ]);
        }

        Expense::query()->create([
            'branch_id' => $accra->id,
            'expense_category_id' => $categories['Rent']->id,
            'user_id' => $owner->id,
            'amount' => 2500,
            'spent_on' => now()->startOfMonth()->toDateString(),
            'note' => 'Shop rent',
        ]);
        Expense::query()->create([
            'branch_id' => $accra->id,
            'expense_category_id' => $categories['Data']->id,
            'user_id' => $cashier->id,
            'amount' => 80,
            'spent_on' => now()->toDateString(),
            'note' => 'Momo bundle',
        ]);
        Expense::query()->create([
            'branch_id' => $accra->id,
            'expense_category_id' => $categories['Transport']->id,
            'user_id' => $manager->id,
            'amount' => 450,
            'spent_on' => now()->toDateString(),
            'note' => 'Urgent restock run',
        ]);

        \App\Models\MomoTransaction::query()->create([
            'branch_id' => $accra->id,
            'user_id' => $cashier->id,
            'type' => 'withdrawal',
            'network' => 'mtn',
            'customer_phone' => '0244001122',
            'amount' => 200,
            'fee' => 3.5,
            'transacted_at' => now()->subHours(2),
        ]);
        \App\Models\MomoTransaction::query()->create([
            'branch_id' => $accra->id,
            'user_id' => $cashier->id,
            'type' => 'deposit',
            'network' => 'telecel',
            'customer_phone' => '0209988776',
            'amount' => 150,
            'fee' => 2,
            'transacted_at' => now()->subHour(),
        ]);

        \App\Models\CashLedger::query()->create([
            'branch_id' => $accra->id,
            'user_id' => $cashier->id,
            'channel' => 'cash',
            'entry_date' => now()->toDateString(),
            'type' => 'opening',
            'amount' => 500,
            'note' => 'Opening drawer',
        ]);
        \App\Models\CashLedger::query()->create([
            'branch_id' => $accra->id,
            'user_id' => $cashier->id,
            'channel' => 'momo',
            'entry_date' => now()->toDateString(),
            'type' => 'opening',
            'amount' => 300,
            'note' => 'Opening wallet',
        ]);

        $transfers = app(TransferService::class);
        $pending = $transfers->create($manager, $accra->id, $kumasi->id, [[
            'product_id' => $products['ACC-CABLE']->id,
            'quantity' => 4,
        ]], 'Cables for Kumasi.');
        $moving = $transfers->create($manager, $accra->id, $kumasi->id, [[
            'product_id' => $products['ACC-BUDS']->id,
            'quantity' => 2,
        ]], 'Earphones in transit.');
        $transfers->dispatch($moving, $manager);
    }
}
