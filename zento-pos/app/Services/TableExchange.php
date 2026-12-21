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
                'selling_price' => $this->field('Selling price', true, ['price', 'sell price', 'retail', 'retail price']),
                'cost_price' => $this->field('Cost price', true, ['cost', 'buy', 'buy price', 'unit cost']),
                'category' => $this->field('Category', false, ['group']),
                'brand' => $this->field('Brand', false, ['make']),
                'model' => $this->field('Model'),
                'barcode' => $this->field('Barcode', false, ['bar code']),
                'reorder_level' => $this->field('Reorder level', false, ['reorder', 'min stock']),
                'track_type' => $this->field('Tracking', false, ['track', 'track type']),
                'description' => $this->field('Description', false, ['details']),
                'is_active' => $this->field('Active', false, ['status']),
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
                'quantity' => $this->field('Quantity', false, ['qty', 'stock', 'on hand', 'units', 'qty on hand']),
                'imeis' => $this->field('IMEIs', false, ['imei', 'serial', 'serials', 'imei numbers']),
                'unit_cost' => $this->field('Unit cost', false, ['cost', 'buy', 'buy price', 'unit cost']),
                'supplier' => $this->field('Supplier', false, ['vendor']),
                'branch' => $this->field('Branch', false, ['shop', 'shop branch']),
            ],
            default => abort(404),
        };
    }

    public function export(string $type, ?int $categoryId = null): StreamedResponse
    {
        $fields = $this->fields($type);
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
        if (in_array($type, ['dealers', 'inventory'], true) && ! BranchContext::id() && ! in_array('branch', $chosen, true)) {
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
            'products' => $this->saveProduct($values),
            'customers' => $this->saveCustomer($values),
            'expenses' => $this->saveExpense($values, $user),
            'dealers' => $this->saveDealer($values, $user),
            'inventory' => $this->saveInventory($values, $user),
            default => 'skipped',
        };
    }

    private function saveProduct(array $values): string
    {
        $name = trim($values['name'] ?? '');
        $sku = trim($values['sku'] ?? '');
        $price = $this->number($values['selling_price'] ?? '');
        $cost = $this->number($values['cost_price'] ?? '');
        if ($name === '' || $sku === '' || $price === null || $cost === null) {
            return 'skipped';
        }

        $product = Product::withTrashed()->where('sku', $sku)->first();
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
            $data['track_type'] = $this->track($values['track_type'] ?? '');
        }
        if (! empty($data['barcode'])) {
            $taken = Product::withTrashed()->where('barcode', $data['barcode'])->when($product, fn ($query) => $query->whereKeyNot($product->id))->exists();
            if ($taken) {
                return 'skipped';
            }
        }

        if ($product) {
            if ($product->trashed()) {
                $product->restore();
            }
            $product->update($data);

            return 'updated';
        }

        Product::query()->create($data);

        return 'created';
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
        $branchId = BranchContext::id();
        if ($user->isOwner() && trim($values['branch'] ?? '') !== '') {
            $branchId = Branch::query()->where('name', trim($values['branch']))->value('id') ?: $branchId;
        }
        $needle = trim($values['product'] ?? '');
        if (! $branchId || $needle === '') {
            return 'skipped';
        }

        $product = Product::query()->where('sku', $needle)->first()
            ?? Product::query()->where('name', $needle)->first();
        if (! $product) {
            return 'skipped';
        }

        $imeis = preg_split('/[\s,;|]+/', (string) ($values['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $quantity = trim($values['quantity'] ?? '') === '' ? 0 : (int) ($this->number($values['quantity']) ?? 0);
        if ($product->tracksImei()) {
            if ($imeis === []) {
                return 'skipped';
            }
            $quantity = count($imeis);
        } elseif ($quantity < 1) {
            return 'skipped';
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

        app(PurchaseService::class)->receive($user, (int) $branchId, $payload);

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

    private function field(string $label, bool $required = false, array $aliases = []): array
    {
        return ['label' => $label, 'required' => $required, 'aliases' => $aliases];
    }

    private function normal(string $value): string
    {
        return (string) str(strtolower($value))->replace(['_', '-'], ' ')->squish();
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

    private function categoryId(string $name, string $fallback): int
    {
        $name = trim($name) !== '' ? trim($name) : $fallback;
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
