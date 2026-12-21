<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TableExchange
{
    public function fields(string $type): array
    {
        return match ($type) {
            'products' => [
                'name' => $this->field('Name', true, ['product', 'item', 'item name', 'product name']),
                'sku' => $this->field('SKU', true, ['code', 'item code', 'product code']),
                'selling_price' => $this->field('Selling price', true, ['price', 'sell price', 'sellingprice', 'retail', 'retail price']),
                'cost_price' => $this->field('Cost price', true, ['cost', 'costprice', 'buy', 'buy price', 'unit cost']),
                'category' => $this->field('Category', false, ['group']),
                'brand' => $this->field('Brand', false, ['make']),
                'model' => $this->field('Model'),
                'barcode' => $this->field('Barcode', false, ['bar code']),
                'reorder_level' => $this->field('Reorder level', false, ['reorder', 'min stock', 'minstock']),
                'track_type' => $this->field('Tracking', false, ['track', 'track type']),
                'description' => $this->field('Description', false, ['details']),
                'is_active' => $this->field('Active', false, ['status']),
                'stock' => $this->field('Stock', false, ['quantity', 'qty', 'on hand'], true),
                'supplier' => $this->field('Supplier', false, ['vendor'], true),
                'imeis' => $this->field('IMEIs', false, ['imei', 'serial', 'serials', 'imei numbers'], true),
            ],
            'customers' => [
                'name' => $this->field('Name', true, ['customer', 'customer name']),
                'phone' => $this->field('Phone', false, ['mobile', 'tel', 'telephone', 'phone number']),
                'email' => $this->field('Email'),
                'address' => $this->field('Address'),
                'notes' => $this->field('Notes', false, ['note']),
            ],
            'expenses' => [
                'category' => $this->field('Category', true, ['expense', 'expense category']),
                'amount' => $this->field('Amount', true, ['cost', 'value']),
                'spent_on' => $this->field('Date', true, ['spent on', 'spent_on']),
                'note' => $this->field('Note', false, ['notes', 'description', 'memo']),
            ],
            'dealers' => [
                'name' => $this->field('Name', true, ['dealer', 'dealer name']),
                'shop_name' => $this->field('Shop', false, ['shop name', 'store']),
                'location' => $this->field('Location', false, ['address', 'area']),
                'phone' => $this->field('Phone', false, ['mobile', 'tel', 'telephone', 'phone number']),
                'notes' => $this->field('Notes', false, ['note']),
                'branch' => $this->field('Branch', false, ['shop branch']),
            ],
            'inventory' => [
                'product' => $this->field('SKU', true, ['product', 'product name', 'name', 'item', 'item name', 'code', 'item code', 'product code']),
                'name' => $this->field('Name', false, ['product name', 'item name'], true),
                'quantity' => $this->field('Quantity', false, ['qty', 'stock', 'on hand', 'units', 'qty on hand']),
                'imeis' => $this->field('IMEIs', false, ['imei', 'serial', 'serials', 'imei numbers']),
                'unit_cost' => $this->field('Unit cost', false, ['cost', 'cost price', 'costprice', 'buy', 'buy price']),
                'selling_price' => $this->field('Selling price', false, ['price', 'sell price', 'sellingprice', 'retail', 'retail price'], true),
                'category' => $this->field('Category', false, ['group'], true),
                'barcode' => $this->field('Barcode', false, ['bar code'], true),
                'reorder_level' => $this->field('Reorder level', false, ['reorder', 'min stock', 'minstock'], true),
                'is_active' => $this->field('Active', false, ['status'], true),
                'supplier' => $this->field('Supplier', false, ['vendor']),
                'branch' => $this->field('Branch', false, ['shop', 'shop branch']),
            ],
            default => abort(404),
        };
    }

    public function export(string $type, ?int $categoryId = null): StreamedResponse
    {
        $fields = array_filter($this->fields($type), fn (array $field) => empty($field['import_only']));
        $headers = array_map(fn (array $field) => $field['label'], $fields);
        $rows = $this->rows($type, $categoryId);

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $type.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(string $type, UploadedFile $file, User $user, ?int $categoryId = null): array
    {
        $parsed = $this->read($file->getRealPath() ?: $file->getPathname());
        if ($parsed['headers'] === []) {
            $this->reject('file', 'The file has no header row.');
        }
        if (count($parsed['rows']) > 2000) {
            $this->reject('file', 'Import up to 2,000 rows at a time.');
        }

        $token = Str::random(24);
        $path = storage_path('app/imports');
        if (! is_dir($path)) {
            mkdir($path, 0775, true);
        }
        $stored = $path.'/'.$user->id.'-'.$token.'.csv';
        $file->move(dirname($stored), basename($stored));
        foreach (glob($path.'/'.$user->id.'-*.csv') ?: [] as $old) {
            if (basename($old) !== basename($stored)) {
                @unlink($old);
            }
        }

        $suggested = $this->suggest($parsed['headers'], $this->fields($type));
        session(["exchange.{$token}" => [
            'type' => $type,
            'path' => $stored,
            'headers' => $parsed['headers'],
            'rows' => array_slice($parsed['rows'], 0, 3),
            'suggested' => $suggested,
            'category_id' => $categoryId,
        ]]);

        return [
            'token' => $token,
            'headers' => $parsed['headers'],
            'sample' => array_slice($parsed['rows'], 0, 3),
            'suggested' => $suggested,
            'ready' => $this->ready($type, $suggested, $parsed['headers']),
        ];
    }

    public function sheet(string $token, User $user): array
    {
        $sheet = session("exchange.{$token}");
        $expected = $user->id.'-'.$token.'.csv';
        abort_unless(is_array($sheet) && is_file($sheet['path'] ?? '') && basename((string) ($sheet['path'] ?? '')) === $expected, 404);

        return $sheet;
    }

    public function commit(string $type, string $token, array $map, User $user): string
    {
        $sheet = $this->sheet($token, $user);
        abort_unless($sheet['type'] === $type, 404);

        $fields = $this->fields($type);
        $chosen = [];
        foreach ($map as $index => $field) {
            if ($field === null || $field === '' || $field === 'ignore') {
                continue;
            }
            if (! isset($fields[$field])) {
                $this->reject('map', 'Choose a shop field for each column.');
            }
            if (in_array($field, $chosen, true)) {
                $this->reject('map', 'Each shop field can only be used once.');
            }
            $chosen[(int) $index] = $field;
        }
        $byField = array_flip($chosen);
        foreach ($fields as $key => $field) {
            if ($field['required'] && ! isset($byField[$key])) {
                $this->reject('map', $field['label'].' still needs a column.');
            }
        }
        if (in_array($type, ['customers', 'expenses'], true) && ! BranchContext::id()) {
            $this->reject('branch', 'Select a branch in the top bar before importing.');
        }
        if ($type === 'dealers' && ! BranchContext::id() && ! in_array('branch', $chosen, true)) {
            $this->reject('branch', 'Select a branch in the top bar before importing.');
        }
        if ($type === 'inventory' && ! $user->isOwner() && ! BranchContext::id()) {
            $this->reject('branch', 'Select a branch in the top bar before importing.');
        }

        $parsed = $this->read($sheet['path']);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $line => $row) {
            $values = [];
            foreach ($byField as $field => $index) {
                $values[$field] = trim((string) ($row[$index] ?? ''));
            }
            if (implode('', $values) === '') {
                continue;
            }
            if ($type === 'products' && empty($values['category']) && ! empty($sheet['category_id'])) {
                $values['category'] = (string) (Category::query()->whereKey($sheet['category_id'])->value('name') ?? '');
            }
            try {
                $result = $this->save($type, $values, $user);
            } catch (\Throwable) {
                $skipped++;

                continue;
            }
            if ($result === 'created') {
                $created++;
            } elseif ($result === 'updated') {
                $updated++;
            } else {
                $skipped++;
            }
        }

        @unlink($sheet['path']);
        session()->forget("exchange.{$token}");

        $label = str(match ($type) {
            'products' => 'product',
            'customers' => 'customer',
            'expenses' => 'expense',
            'inventory' => 'stock line',
            default => 'dealer',
        })->plural($created);
        $message = "Imported {$created} {$label}.";
        if ($updated > 0) {
            $message .= " Updated {$updated}.";
        }
        if ($skipped > 0) {
            $message .= " Skipped {$skipped}.";
        }

        app(ActivityLogger::class)->log('import.completed', $message);

        return $message;
    }

    private function save(string $type, array $values, User $user): string
    {
        return match ($type) {
            'products' => $this->saveProduct($values, $user),
            'customers' => $this->saveCustomer($values),
            'expenses' => $this->saveExpense($values, $user),
            'dealers' => $this->saveDealer($values, $user),
            'inventory' => $this->saveInventory($values, $user),
            default => 'skipped',
        };
    }

    private function saveProduct(array $values, User $user): string
    {
        $product = $this->writeProduct($values);
        if (! $product) {
            return 'skipped';
        }

        $this->receiveOpeningStock($product, $values, $user);

        return $product->wasRecentlyCreated ? 'created' : 'updated';
    }

    private function receiveOpeningStock(Product $product, array $values, User $user): void
    {
        $raw = array_key_exists('stock', $values) ? $values['stock'] : ($values['quantity'] ?? '');
        $quantity = trim((string) $raw) === '' ? 0 : (int) ($this->number((string) $raw) ?? 0);
        if ($quantity < 1 || $product->tracksImei()) {
            return;
        }

        foreach ($this->stockBranches($user, $values) as $branchId) {
            if (app(StockService::class)->onHand($product->id, $branchId) > 0) {
                continue;
            }
            $this->receiveQuantity($product, $branchId, $quantity, $values, $user);
        }
    }

    private function receiveQuantity(Product $product, int $branchId, int $quantity, array $values, User $user): void
    {
        $payload = [
            'purchased_on' => now()->toDateString(),
            'notes' => 'Imported from a spreadsheet.',
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_cost' => $this->number($values['cost_price'] ?? ($values['unit_cost'] ?? '')) ?? (float) $product->cost_price,
                'imeis' => '',
            ]],
        ];
        $supplierName = trim($values['supplier'] ?? '');
        if ($supplierName !== '') {
            $supplier = Supplier::query()->where('name', $supplierName)->first();
            if ($supplier) {
                $payload['supplier_id'] = $supplier->id;
            } else {
                $payload['new_supplier'] = $supplierName;
            }
        }

        app(PurchaseService::class)->receive($user, $branchId, $payload);
    }

    /**
     * @return list<int>
     */
    private function stockBranches(User $user, array $values): array
    {
        if ($user->isOwner() && trim($values['branch'] ?? '') !== '') {
            $id = Branch::query()->where('name', trim($values['branch']))->value('id');

            return $id ? [(int) $id] : [];
        }

        $selected = BranchContext::id();
        if ($selected) {
            return [$selected];
        }

        if (! $user->isOwner()) {
            return [];
        }

        return Branch::query()->where('is_active', true)->orderBy('name')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function writeProduct(array $values): ?Product
    {
        $name = $this->label($values['name'] ?? '');
        $sku = trim($values['sku'] ?? '');
        $price = $this->number($values['selling_price'] ?? '');
        $cost = $this->number($values['cost_price'] ?? '');
        if ($name === '' || $sku === '' || $price === null || $cost === null) {
            return null;
        }

        $product = $this->productFor($sku, $name);
        $sku = $product?->sku ?: $this->freeSku($sku, $name);
        $data = [
            'name' => Str::limit($name, 150, ''),
            'sku' => Str::limit($sku, 50, ''),
            'cost_price' => $cost,
            'selling_price' => $price,
        ];
        $this->fillOptional($data, $values, 'model', 150);
        $this->fillOptional($data, $values, 'barcode', 50);
        $this->fillOptional($data, $values, 'description', 1000);
        if (array_key_exists('category', $values) && (trim($values['category']) !== '' || ! $product)) {
            $data['category_id'] = $this->categoryId($values['category'], 'Accessories');
        } elseif (! $product) {
            $data['category_id'] = $this->categoryId('', 'Accessories');
        }
        if (array_key_exists('brand', $values)) {
            $data['brand_id'] = $this->brandId($values['brand']);
        }
        if (array_key_exists('reorder_level', $values) && trim($values['reorder_level']) !== '') {
            $data['reorder_level'] = max(0, (int) ($this->number($values['reorder_level']) ?? 2));
        }
        if (array_key_exists('is_active', $values) && trim($values['is_active']) !== '') {
            $data['is_active'] = $this->truthy($values['is_active']);
        }
        if (! $product || ! $product->movements()->exists()) {
            $category = isset($data['category_id'])
                ? (string) Category::query()->whereKey($data['category_id'])->value('name')
                : (string) ($product?->category?->name ?? '');
            $data['track_type'] = $this->trackFor($values, $category, $name);
        }
        if (! empty($data['barcode'])) {
            $taken = Product::withTrashed()->where('barcode', $data['barcode'])->when($product, fn ($query) => $query->whereKeyNot($product->id))->exists();
            if ($taken) {
                return null;
            }
        }

        if ($product) {
            if ($product->trashed()) {
                $product->restore();
            }
            $product->update($data);

            return $product->fresh();
        }

        return Product::query()->create($data);
    }

    private function saveCustomer(array $values): string
    {
        $branchId = BranchContext::id();
        $name = trim($values['name'] ?? '');
        if (! $branchId || $name === '') {
            return 'skipped';
        }
        $phone = array_key_exists('phone', $values) ? $this->nullable($values['phone'], 30) : null;
        $existing = Customer::query()->where('branch_id', $branchId)
            ->when($phone, fn ($query) => $query->where('phone', $phone), fn ($query) => $query->where('name', $name))
            ->first();
        $data = ['name' => Str::limit($name, 150, ''), 'branch_id' => $branchId];
        if (array_key_exists('phone', $values)) {
            $data['phone'] = $phone;
        }
        if (array_key_exists('email', $values)) {
            $email = $this->nullable($values['email'], 150);
            $data['email'] = ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : null;
        }
        $this->fillOptional($data, $values, 'address', 200);
        $this->fillOptional($data, $values, 'notes', 500);
        if ($existing) {
            $existing->update($data);

            return 'updated';
        }
        Customer::query()->create($data);

        return 'created';
    }

    private function saveExpense(array $values, User $user): string
    {
        $branchId = BranchContext::id();
        $amount = $this->number($values['amount'] ?? '');
        $date = $this->date($values['spent_on'] ?? '');
        $category = trim($values['category'] ?? '');
        if (! $branchId || $amount === null || $amount <= 0 || ! $date || $category === '') {
            return 'skipped';
        }
        $record = ExpenseCategory::query()->firstOrCreate(['name' => Str::limit($category, 80, '')]);
        Expense::query()->create([
            'branch_id' => $branchId,
            'expense_category_id' => $record->id,
            'user_id' => $user->id,
            'amount' => $amount,
            'spent_on' => $date,
            'note' => $this->nullable($values['note'] ?? '', 200),
        ]);

        return 'created';
    }

    private function saveDealer(array $values, User $user): string
    {
        $name = trim($values['name'] ?? '');
        if ($name === '') {
            return 'skipped';
        }
        $branchId = BranchContext::id();
        if ($user->isOwner() && ($values['branch'] ?? '') !== '') {
            $branchId = \App\Models\Branch::query()->where('name', $values['branch'])->value('id') ?: $branchId;
        }
        if (! $branchId) {
            return 'skipped';
        }
        $existing = Dealer::withTrashed()->where('branch_id', $branchId)->where('name', $name)->first();
        $data = [
            'name' => Str::limit($name, 150, ''),
            'branch_id' => $branchId,
            'is_active' => true,
        ];
        $this->fillOptional($data, $values, 'shop_name', 150);
        $this->fillOptional($data, $values, 'location', 150);
        $this->fillOptional($data, $values, 'phone', 30);
        $this->fillOptional($data, $values, 'notes', 500);
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update($data);

            return 'updated';
        }
        Dealer::query()->create($data);

        return 'created';
    }

    private function saveInventory(array $values, User $user): string
    {
        $branches = $this->stockBranches($user, $values);
        $sku = trim($values['sku'] ?? '');
        $name = $this->label($values['name'] ?? '');
        $needle = trim($values['product'] ?? '');
        if ($sku === '' && $needle !== '') {
            $sku = $needle;
        }
        if ($name === '' && $needle !== '' && $needle !== $sku) {
            $name = $this->label($needle);
        }
        if ($branches === [] || ($sku === '' && $name === '' && $needle === '')) {
            return 'skipped';
        }

        $product = $this->findStockProduct($sku, $name, $needle);
        $created = false;
        if (! $product) {
            $product = $this->writeProduct([
                'name' => $name !== '' ? $name : $needle,
                'sku' => $sku !== '' ? $sku : $needle,
                'selling_price' => $values['selling_price'] ?? '',
                'cost_price' => $values['unit_cost'] ?? ($values['cost_price'] ?? ''),
                'category' => $values['category'] ?? '',
                'barcode' => $values['barcode'] ?? '',
                'reorder_level' => $values['reorder_level'] ?? '',
                'is_active' => $values['is_active'] ?? '',
                'track_type' => $values['track_type'] ?? '',
                'quantity' => $values['quantity'] ?? '',
                'imeis' => $values['imeis'] ?? '',
            ]);
            $created = (bool) $product;
        }
        if (! $product) {
            return 'skipped';
        }

        $imeis = preg_split('/[\s,;|]+/', (string) ($values['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $quantity = trim($values['quantity'] ?? '') === '' ? 0 : (int) ($this->number($values['quantity']) ?? 0);
        if ($product->tracksImei()) {
            if ($imeis === [] || count($branches) !== 1) {
                return $created ? 'created' : 'skipped';
            }
            $quantity = count($imeis);
        } elseif ($quantity < 1) {
            return $created ? 'created' : 'updated';
        }

        $cost = $this->number($values['unit_cost'] ?? '');
        $payload = [
            'purchased_on' => now()->toDateString(),
            'notes' => 'Imported from a spreadsheet.',
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_cost' => $cost ?? (float) $product->cost_price,
                'imeis' => $product->tracksImei() ? implode("\n", $imeis) : '',
            ]],
        ];
        $supplierName = trim($values['supplier'] ?? '');
        if ($supplierName !== '') {
            $supplier = Supplier::query()->where('name', $supplierName)->first();
            if ($supplier) {
                $payload['supplier_id'] = $supplier->id;
            } else {
                $payload['new_supplier'] = $supplierName;
            }
        }

        foreach ($branches as $branchId) {
            app(PurchaseService::class)->receive($user, $branchId, $payload);
        }

        return 'created';
    }

    private function rows(string $type, ?int $categoryId = null): array
    {
        return match ($type) {
            'products' => Product::query()->with(['category', 'brand'])->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))->orderBy('name')->get()->map(fn (Product $product) => [
                $product->name,
                $product->sku,
                $product->selling_price,
                $product->cost_price,
                $product->category?->name,
                $product->brand?->name,
                $product->model,
                $product->barcode,
                $product->reorder_level,
                $product->track_type,
                $product->description,
                $product->is_active ? 'yes' : 'no',
            ])->all(),
            'customers' => Customer::query()->forBranch()->orderBy('name')->get()->map(fn (Customer $customer) => [
                $customer->name, $customer->phone, $customer->email, $customer->address, $customer->notes,
            ])->all(),
            'expenses' => Expense::query()->with('category')->forBranch()->orderBy('spent_on')->get()->map(fn (Expense $expense) => [
                $expense->category?->name, $expense->amount, $expense->spent_on?->toDateString(), $expense->note,
            ])->all(),
            'dealers' => Dealer::query()->with('branch')->forBranch()->orderBy('name')->get()->map(fn (Dealer $dealer) => [
                $dealer->name, $dealer->shop_name, $dealer->location, $dealer->phone, $dealer->notes, $dealer->branch?->name,
            ])->all(),
            'inventory' => $this->inventoryRows(),
            default => [],
        };
    }

    private function inventoryRows(): array
    {
        $branchId = BranchContext::id();
        $branches = $branchId
            ? Branch::query()->whereKey($branchId)->get()
            : Branch::query()->where('is_active', true)->orderBy('name')->get();
        $quantities = StockMovement::query()
            ->selectRaw('product_id, branch_id, SUM(quantity) as qty')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->groupBy('product_id', 'branch_id')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.'-'.$row->branch_id);
        $imeis = ProductUnit::query()
            ->where('status', 'in_stock')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('imei')
            ->get()
            ->groupBy(fn ($unit) => $unit->product_id.'-'.$unit->branch_id);

        $rows = [];
        foreach (Product::query()->orderBy('name')->get() as $product) {
            foreach ($branches as $branch) {
                $key = $product->id.'-'.$branch->id;
                $onHand = (int) ($quantities[$key]->qty ?? 0);
                $serials = ($imeis[$key] ?? collect())->pluck('imei')->implode(' ');
                if ($onHand <= 0 && $serials === '') {
                    continue;
                }
                $rows[] = [$product->sku, $onHand > 0 ? $onHand : '', $serials, $product->cost_price, '', $branch->name];
            }
        }

        return $rows;
    }

    public function suggest(array $headers, array $fields): array
    {
        $map = [];
        $used = [];
        foreach ($headers as $index => $header) {
            $normal = $this->normal($header);
            foreach ($fields as $key => $field) {
                if (isset($used[$key])) {
                    continue;
                }
                $names = array_merge([$key, $field['label']], $field['aliases']);
                if (in_array($normal, array_map(fn ($name) => $this->normal($name), $names), true)) {
                    $map[$index] = $key;
                    $used[$key] = true;
                    break;
                }
            }
        }

        if (isset($fields['product'])) {
            $map = $this->preferSku($headers, $map, $fields);
        }

        return $map;
    }

    private function preferSku(array $headers, array $map, array $fields): array
    {
        $skuIndex = null;
        foreach ($headers as $index => $header) {
            if (in_array($this->normal($header), ['sku', 'code', 'item code', 'product code'], true)) {
                $skuIndex = $index;
                break;
            }
        }
        if ($skuIndex === null) {
            return $map;
        }

        $current = array_search('product', $map, true);
        if ($current === $skuIndex) {
            return $map;
        }
        if ($current !== false) {
            unset($map[$current]);
            if (isset($fields['name']) && ! in_array('name', $map, true)) {
                $map[$current] = 'name';
            }
        }
        if (! isset($map[$skuIndex]) || $map[$skuIndex] === 'name') {
            if (($map[$skuIndex] ?? null) === 'name') {
                unset($map[$skuIndex]);
            }
            $map[$skuIndex] = 'product';
        }

        return $map;
    }

    public function ready(string $type, array $suggested, array $headers): bool
    {
        $fields = $this->fields($type);
        $chosen = array_values($suggested);
        if (count($chosen) !== count(array_unique($chosen))) {
            return false;
        }
        foreach ($fields as $key => $field) {
            if ($field['required'] && ! in_array($key, $chosen, true)) {
                return false;
            }
        }
        foreach ($headers as $index => $header) {
            if (! isset($suggested[$index]) && trim((string) $header) !== '') {
                return false;
            }
        }

        return true;
    }

    private function read(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return ['headers' => [], 'rows' => []];
        }
        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);
            return ['headers' => [], 'rows' => []];
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? $first;
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        rewind($handle);
        $headers = [];
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($headers === []) {
                $headers = array_map(fn ($cell) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell) ?? ''), $row);
                continue;
            }
            if (implode('', array_map('trim', $row)) === '') {
                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function fillOptional(array &$data, array $values, string $key, int $limit): void
    {
        if (array_key_exists($key, $values)) {
            $data[$key] = $this->nullable($values[$key], $limit);
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function field(string $label, bool $required = false, array $aliases = [], bool $importOnly = false): array
    {
        return ['label' => $label, 'required' => $required, 'aliases' => $aliases, 'import_only' => $importOnly];
    }

    private function normal(string $value): string
    {
        $value = preg_replace('/([a-z])([A-Z])/', '$1 $2', $value) ?? $value;

        return (string) str(strtolower($value))->replace(['_', '-'], ' ')->squish();
    }

    private function label(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function nullable(string $value, int $limit): ?string
    {
        $value = trim($value);

        return $value === '' ? null : Str::limit($value, $limit, '');
    }

    private function number(string $value): ?float
    {
        $value = trim(preg_replace('/[^\d,.\-]/', '', $value) ?? '');
        if ($value === '' || $value === '-') {
            return null;
        }
        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = strrpos($value, ',') > strrpos($value, '.')
                ? str_replace(',', '.', str_replace('.', '', $value))
                : str_replace(',', '', $value);
        } elseif (str_contains($value, ',')) {
            $value = preg_match('/,\d{1,2}$/', $value) ? str_replace(',', '.', $value) : str_replace(',', '', $value);
        }

        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function date(string $value): ?string
    {
        $value = trim($value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }
            if ($parsed instanceof Carbon && $parsed->format($format) === $value) {
                return $parsed->toDateString();
            }
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function truthy(string $value): bool
    {
        return ! in_array($this->normal($value), ['0', 'no', 'n', 'false', 'inactive', 'off'], true);
    }

    private function track(string $value): string
    {
        $normal = $this->normal($value);

        return str_contains($normal, 'imei') || str_contains($normal, 'phone') ? 'imei' : 'quantity';
    }

    private function trackFor(array $values, string $category, string $name): string
    {
        if (trim($values['track_type'] ?? '') !== '') {
            return $this->track($values['track_type']);
        }
        $imeis = preg_split('/[\s,;|]+/', (string) ($values['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($imeis !== []) {
            return 'imei';
        }
        $phone = $this->phoneLabel($category) || $this->phoneLabel($name);
        $counted = array_key_exists('stock', $values) || array_key_exists('quantity', $values);
        if ($phone && $counted) {
            return 'quantity';
        }

        return $phone ? 'imei' : 'quantity';
    }

    private function phoneLabel(string $value): bool
    {
        $normal = $this->normal($value);

        return in_array($normal, ['phone', 'phones', 'iphone', 'iphones', 'handset', 'handsets'], true)
            || str_contains($normal, 'iphone');
    }

    private function productFor(string $sku, string $name): ?Product
    {
        $sku = trim($sku);
        $matches = Product::withTrashed()->where(function ($query) use ($sku) {
            $query->where('sku', $sku)->orWhere('sku', 'like', $sku.'-%');
        })->orderBy('id')->get();

        foreach ($matches as $product) {
            if ($this->label($product->name) === $name && ($product->sku === $sku || str_starts_with((string) $product->sku, $sku.'-'))) {
                return $product;
            }
        }

        $exact = $matches->firstWhere('sku', $sku);
        if ($exact && $this->label($exact->name) === $name) {
            return $exact;
        }
        if ($exact) {
            return null;
        }

        return Product::withTrashed()->where('sku', $sku)->first();
    }

    private function freeSku(string $sku, string $name): string
    {
        $sku = Str::limit(trim($sku), 50, '');
        $taken = Product::withTrashed()->where('sku', $sku)->first();
        if (! $taken || $this->label($taken->name) === $name) {
            return $sku;
        }
        for ($i = 2; $i < 1000; $i++) {
            $candidate = Str::limit($sku, 46, '').'-'.$i;
            $existing = Product::withTrashed()->where('sku', $candidate)->first();
            if (! $existing || $this->label($existing->name) === $name) {
                return $candidate;
            }
        }

        return Str::limit($sku, 40, '').'-'.Str::lower(Str::random(6));
    }

    private function findStockProduct(string $sku, string $name, string $needle): ?Product
    {
        if ($sku !== '' && $name !== '') {
            $matched = $this->productFor($sku, $name);
            if ($matched && ! $matched->trashed()) {
                return $matched;
            }
        }
        if ($sku !== '') {
            $bySku = Product::query()->where('sku', $sku)->first();
            if ($bySku && ($name === '' || $this->label($bySku->name) === $name)) {
                return $bySku;
            }
        }
        if ($name !== '') {
            $byName = Product::query()->where('name', $name)->first();
            if ($byName) {
                return $byName;
            }
        }
        if ($needle === '') {
            return null;
        }

        return Product::query()->where('sku', $needle)->first()
            ?? Product::query()->where('name', $needle)->first();
    }

    private function categoryId(string $name, string $fallback): int
    {
        $name = trim($name) !== '' ? trim($name) : $fallback;
        if ($this->phoneLabel($name)) {
            $name = Category::query()->where('name', 'Phones')->value('name') ?: 'Phones';
        } elseif (in_array($this->normal($name), ['accessory', 'accessories'], true)) {
            $name = Category::query()->where('name', 'Accessories')->value('name') ?: 'Accessories';
        }
        $existing = Category::query()->where('name', $name)->first();
        if ($existing) {
            return $existing->id;
        }
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 1;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return Category::query()->create(['name' => Str::limit($name, 80, ''), 'slug' => $slug])->id;
    }

    private function brandId(string $name): ?int
    {
        $name = trim($name);

        return $name === '' ? null : Brand::query()->firstOrCreate(['name' => Str::limit($name, 80, '')])->id;
    }
}
