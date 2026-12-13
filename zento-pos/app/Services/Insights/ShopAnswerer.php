<?php

namespace App\Services\Insights;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Expense;
use App\Models\MomoTransaction;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Transfer;
use App\Models\User;
use App\Services\ProfitService;
use App\Services\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ShopAnswerer
{
    public function __construct(
        private StockService $stock,
        private ProfitService $profit,
    ) {}

    /**
     * @return array{question: string, answer: string, lines: list<string>, url: ?string}
     */
    public function answer(string $question, ?int $branchId): array
    {
        $q = $this->normalize($question);
        [$from, $to, $period] = $this->period($q);
        $place = $branchId ? 'at this shop' : 'across all shops';

        if ($imei = $this->imei($q)) {
            return $this->aboutImei($question, $imei);
        }

        if (preg_match('/rcp-[\d-]+/i', $question, $match)) {
            return $this->aboutReceipt($question, strtoupper($match[0]), $branchId);
        }

        if (preg_match('/po-\d+/i', $question, $match)) {
            return $this->aboutPurchase($question, strtoupper($match[0]), $branchId);
        }

        $products = $this->mentionedProducts($q);

        if ($products->isNotEmpty() && $this->mentions($q, ['stock', 'left', 'available', 'on hand', 'reorder'])) {
            return $this->aboutProductStock($question, $products, $branchId);
        }

        if ($products->isNotEmpty()) {
            return $this->aboutProductSales($question, $products, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['out of stock', 'low stock', 'running low', 'reorder'])) {
            return $this->aboutStockLevels($question, $branchId, str_contains($q, 'low') && ! str_contains($q, 'out of stock'));
        }

        if ($this->mentions($q, ['expense', 'expenses', 'spent', 'spending'])) {
            return $this->aboutExpenses($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['profit', 'net', 'gross'])) {
            return $this->aboutProfit($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['dealer', 'dealers', 'consignment'])) {
            return $this->aboutDealers($question, $branchId);
        }

        if ($this->mentions($q, ['customer', 'customers', 'credit'])) {
            return $this->aboutCustomers($question, $branchId);
        }

        if ($this->mentions($q, ['transfer', 'transfers', 'in transit'])) {
            return $this->aboutTransfers($question, $from, $to, $period, $branchId);
        }

        if ($this->mentions($q, ['happened', 'activity', 'recent', 'what did', 'who did'])) {
            return $this->aboutActivity($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['who sold', 'top staff', 'cashier', 'staff sold', 'best staff'])) {
            return $this->aboutStaff($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['deposit', 'withdrawal', 'commission', 'telecel', 'mtn'])) {
            return $this->aboutMomoFloat($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['product sold', 'products sold', 'what sold', 'items sold', 'best sell', 'top product', 'most sold', 'what did we sell', 'what have we sold'])) {
            return $this->aboutProductsSold($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['how many sale', 'how many sales', 'number of sale', 'number of sales', 'how many receipt'])) {
            return $this->aboutSalesCount($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['sale', 'sales', 'revenue', 'income', 'takings', 'made'])) {
            return $this->aboutSales($question, $from, $to, $period, $branchId, $place);
        }

        if ($this->mentions($q, ['sold'])) {
            return $this->aboutProductsSold($question, $from, $to, $period, $branchId, $place);
        }

        return $this->reply(
            $question,
            'I can answer from what this shop has recorded. Ask about sales, products sold, stock, expenses, profit, dealers, customers, transfers, or what happened today.',
            [
                'Try “total sales for the week”.',
                'Try “products sold today”.',
                'Try “what is out of stock”.',
            ],
        );
    }

    private function aboutSales(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $summary = $this->profit->summarize($from, $to, $branchId);
        $count = (int) $summary['sales_count'];

        if ($count === 0) {
            return $this->reply($question, "For {$period}, {$place}, you have not recorded any sales.", [], route('sales.index'));
        }

        $receipts = $count === 1 ? '1 receipt' : "{$count} receipts";
        $answer = "For {$period}, {$place}, you made ".money($summary['revenue'])." in sales, from {$receipts}.";

        $methods = $summary['sales']->groupBy('payment_method')->map(fn ($rows) => round((float) $rows->sum('total'), 2));
        $lines = [];

        foreach (['cash' => 'Cash', 'momo' => 'MoMo', 'card' => 'Card', 'split' => 'Split'] as $key => $label) {
            if (($methods[$key] ?? 0) > 0) {
                $lines[] = "{$label}: ".money($methods[$key]);
            }
        }

        $lines[] = 'Gross profit '.money($summary['gross_profit']).'.';

        return $this->reply($question, $answer, $lines, route('sales.index'));
    }

    private function aboutSalesCount(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $summary = $this->profit->summarize($from, $to, $branchId);
        $count = (int) $summary['sales_count'];
        $receipts = $count === 1 ? '1 receipt' : "{$count} receipts";

        return $this->reply(
            $question,
            "For {$period}, {$place}, you recorded {$receipts}, totalling ".money($summary['revenue']).'.',
            [],
            route('sales.index'),
        );
    }

    private function aboutProductsSold(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $rows = $this->profit->topProducts($from, $to, $branchId, 8);

        if ($rows->isEmpty()) {
            return $this->reply($question, "For {$period}, {$place}, nothing has been sold.", [], route('reports.sales'));
        }

        $names = Product::query()->whereIn('id', $rows->pluck('product_id'))->pluck('name', 'id');
        $units = (int) $rows->sum('qty');
        $lead = $names[$rows[0]->product_id] ?? 'One product';
        $answer = "For {$period}, {$place}, you sold {$units} units. {$lead} led, with ".(int) $rows[0]->qty.' sold for '.money($rows[0]->revenue).'.';
        $lines = $rows->map(function ($row) use ($names) {
            $name = $names[$row->product_id] ?? 'Item';

            return "{$name} — ".(int) $row->qty.' sold — '.money($row->revenue);
        })->all();

        return $this->reply($question, $answer, $lines, route('reports.sales'));
    }

    private function aboutProductSales(string $question, Collection $products, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $lines = [];

        foreach ($products->take(3) as $product) {
            $row = SaleItem::query()
                ->where('product_id', $product->id)
                ->whereHas('sale', function ($query) use ($from, $to, $branchId) {
                    $query->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                        ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId));
                })
                ->selectRaw('COALESCE(SUM(quantity), 0) as qty, COALESCE(SUM(total), 0) as revenue')
                ->first();
            $qty = (int) $row->qty;
            $onHand = $this->stock->onHand($product->id, $branchId);
            $sold = $qty === 0
                ? 'none sold'
                : "{$qty} sold for ".money($row->revenue);
            $lines[] = "{$product->name}: {$sold}. {$onHand} still on hand.";
        }

        $first = $products->first();
        $answer = "For {$period}, {$place}, here is {$first->name}.";

        if ($products->count() > 1) {
            $answer = "For {$period}, {$place}, I found ".$products->take(3)->count().' matching products.';
        }

        return $this->reply($question, $answer, $lines, route('products.show', $first));
    }

    private function aboutProductStock(string $question, Collection $products, ?int $branchId): array
    {
        $lines = $products->take(5)->map(function (Product $product) use ($branchId) {
            $qty = $this->stock->onHand($product->id, $branchId);
            $state = $qty <= 0 ? 'out of stock' : ($qty <= $product->reorder_level ? 'low' : 'in stock');

            return "{$product->name}: {$qty} on hand, {$state}. Selling price ".money($product->selling_price).'.';
        })->all();

        $name = $products->count() === 1 ? $products->first()->name : 'those products';

        return $this->reply($question, "Here is the stock for {$name}.", $lines, route('inventory.index'));
    }

    private function aboutStockLevels(string $question, ?int $branchId, bool $includeLow): array
    {
        $onHand = $this->stock->onHandMap($branchId);
        $lines = [];

        foreach (Product::query()->where('is_active', true)->orderBy('name')->get() as $product) {
            $qty = $onHand[$product->id] ?? 0;
            $low = $qty <= $product->reorder_level;
            $out = $qty <= 0;

            if ($includeLow ? $low : $out) {
                $lines[] = $out ? "{$product->name} is out of stock." : "{$product->name} has {$qty} left. Reorder level is {$product->reorder_level}.";
            }
        }

        if ($lines === []) {
            $answer = $includeLow
                ? 'Nothing is low or out of stock right now.'
                : 'Nothing is out of stock right now.';

            return $this->reply($question, $answer, [], route('inventory.index'));
        }

        $count = count($lines);
        $label = $includeLow ? 'low or out of stock' : 'out of stock';
        $answer = $count === 1 ? "1 product is {$label}." : "{$count} products are {$label}.";

        return $this->reply($question, $answer, array_slice($lines, 0, 8), route('inventory.index', ['filter' => 'low']));
    }

    private function aboutExpenses(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $rows = Expense::query()
            ->with('category')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->get();
        $total = round((float) $rows->sum('amount'), 2);

        if ($rows->isEmpty()) {
            return $this->reply($question, "For {$period}, {$place}, no expenses were recorded.", [], route('expenses.index'));
        }

        $lines = $rows->groupBy(fn ($expense) => $expense->category?->name ?? 'Other')
            ->map(fn ($group, $name) => "{$name}: ".money($group->sum('amount')))
            ->values()
            ->all();

        return $this->reply($question, "For {$period}, {$place}, expenses came to ".money($total).'.', $lines, route('expenses.index'));
    }

    private function aboutProfit(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $summary = $this->profit->summarize($from, $to, $branchId);

        return $this->reply(
            $question,
            "For {$period}, {$place}, gross profit was ".money($summary['gross_profit']).' and net profit was '.money($summary['net_profit']).'.',
            [
                'Sales '.money($summary['revenue']).'.',
                'Cost of goods '.money($summary['cogs']).'.',
                'Expenses '.money($summary['expenses']).'.',
            ],
            route('profit.index'),
        );
    }

    private function aboutDealers(string $question, ?int $branchId): array
    {
        $dealers = Dealer::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->where('is_active', true)
            ->withLedger()
            ->get()
            ->filter(fn (Dealer $dealer) => $dealer->balance() > 0.009)
            ->sortByDesc(fn (Dealer $dealer) => $dealer->balance())
            ->values();

        if ($dealers->isEmpty()) {
            return $this->reply($question, 'No dealer currently owes this shop.', [], route('dealers.index'));
        }

        $total = round((float) $dealers->sum(fn (Dealer $dealer) => $dealer->balance()), 2);
        $lines = $dealers->take(6)->map(fn (Dealer $dealer) => "{$dealer->name} owes ".money($dealer->balance()).'.')->all();

        return $this->reply($question, 'Dealers still owe '.money($total).'.', $lines, route('dealers.index'));
    }

    private function aboutCustomers(string $question, ?int $branchId): array
    {
        $customers = Customer::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->filter(fn (Customer $customer) => $customer->outstandingBalance() > 0.009)
            ->sortByDesc(fn (Customer $customer) => $customer->outstandingBalance())
            ->values();

        if ($customers->isEmpty()) {
            return $this->reply($question, 'No customer has an outstanding balance.', [], route('customers.index'));
        }

        $lines = $customers->take(6)->map(fn (Customer $customer) => "{$customer->name} owes ".money($customer->outstandingBalance()).'.')->all();

        return $this->reply($question, $customers->count().' customers still owe money.', $lines, route('customers.index'));
    }

    private function aboutTransfers(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId): array
    {
        $transfers = Transfer::query()
            ->with(['fromBranch', 'toBranch'])
            ->when($branchId, function ($query) use ($branchId) {
                $query->where(function ($inner) use ($branchId) {
                    $inner->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId);
                });
            })
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->latest()
            ->limit(8)
            ->get();

        if ($transfers->isEmpty()) {
            return $this->reply($question, "For {$period}, there were no stock transfers.", [], route('transfers.index'));
        }

        $lines = $transfers->map(function (Transfer $transfer) {
            $from = $transfer->fromBranch?->name ?? 'A shop';
            $to = $transfer->toBranch?->name ?? 'another shop';

            return "{$transfer->reference}: {$from} to {$to}, ".str_replace('_', ' ', $transfer->status).'.';
        })->all();

        return $this->reply($question, "For {$period}, there ".($transfers->count() === 1 ? 'was 1 transfer' : 'were '.$transfers->count().' transfers').'.', $lines, route('transfers.index'));
    }

    private function aboutActivity(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $logs = ActivityLog::query()
            ->with('user')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->latest()
            ->limit(8)
            ->get();

        if ($logs->isEmpty()) {
            return $this->reply($question, "For {$period}, {$place}, nothing new was recorded.", [], route('activity.index'));
        }

        $lines = $logs->map(function (ActivityLog $log) {
            $who = $log->user?->name ?? 'Someone';

            return $who.' — '.$log->description;
        })->all();

        $count = $logs->count();

        return $this->reply($question, "For {$period}, {$place}, here ".($count === 1 ? 'is the latest action' : "are the latest {$count} actions").'.', $lines, route('activity.index'));
    }

    private function aboutStaff(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $rows = $this->profit->topStaff($from, $to, $branchId, 5);

        if ($rows->isEmpty()) {
            return $this->reply($question, "For {$period}, {$place}, no one recorded a sale.", [], route('sales.index'));
        }

        $names = User::query()->whereIn('id', $rows->pluck('user_id'))->pluck('name', 'id');
        $lead = $names[$rows[0]->user_id] ?? 'A staff member';
        $lines = $rows->map(function ($row) use ($names) {
            $name = $names[$row->user_id] ?? 'Staff';

            return "{$name} — ".(int) $row->sales_count.' receipts — '.money($row->revenue);
        })->all();

        return $this->reply($question, "For {$period}, {$place}, {$lead} sold the most, ".money($rows[0]->revenue).'.', $lines, route('sales.index'));
    }

    private function aboutMomoFloat(string $question, Carbon $from, Carbon $to, string $period, ?int $branchId, string $place): array
    {
        $rows = MomoTransaction::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereBetween('transacted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get();

        if ($rows->isEmpty()) {
            return $this->reply($question, "For {$period}, {$place}, no MoMo float transactions were recorded.", [], route('momo.index'));
        }

        $amount = round((float) $rows->sum('amount'), 2);
        $fee = round((float) $rows->sum('fee'), 2);
        $lines = $rows->groupBy('type')->map(fn ($group, $type) => ucfirst($type).': '.money($group->sum('amount')).' across '.$group->count())->values()->all();

        return $this->reply($question, "For {$period}, {$place}, MoMo float transactions totalled ".money($amount).', and commission was '.money($fee).'.', $lines, route('momo.index'));
    }

    private function aboutImei(string $question, string $imei): array
    {
        $unit = ProductUnit::query()->with(['product', 'branch', 'dealer'])->where('imei', $imei)->first();

        if (! $unit) {
            return $this->reply($question, "I cannot find IMEI {$imei} in the shop.", [], route('imei.index', ['q' => $imei]));
        }

        $where = $unit->branch?->name ?? 'a shop';
        $status = str_replace('_', ' ', $unit->status);
        $extra = $unit->dealer ? ' It is with '.$unit->dealer->name.'.' : '';

        return $this->reply(
            $question,
            "{$unit->product?->name} with IMEI {$imei} is {$status} at {$where}.{$extra}",
            [],
            route('imei.index', ['q' => $imei]),
        );
    }

    private function aboutReceipt(string $question, string $receipt, ?int $branchId): array
    {
        $sale = Sale::query()
            ->with(['customer', 'user', 'items'])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->where('receipt_no', $receipt)
            ->first();

        if (! $sale) {
            return $this->reply($question, "I cannot find receipt {$receipt} for this shop.", [], route('sales.index'));
        }

        $who = $sale->customer?->name ?? 'a walk-in customer';
        $by = $sale->user?->name ?? 'staff';

        return $this->reply(
            $question,
            "{$receipt} was ".money($sale->total)." on ".$sale->sold_at->timezone(config('app.timezone'))->format('d M Y, H:i').", paid by ".strtoupper($sale->payment_method)." to {$who}. {$by} made the sale.",
            $sale->items->map(fn (SaleItem $item) => trim($item->description.' × '.$item->quantity.' — '.money($item->total)))->all(),
            route('sales.show', $sale),
        );
    }

    private function aboutPurchase(string $question, string $reference, ?int $branchId): array
    {
        $purchase = Purchase::query()
            ->with(['supplier', 'items.product'])
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->where('reference', $reference)
            ->first();

        if (! $purchase) {
            return $this->reply($question, "I cannot find stock-in receipt {$reference} for this shop.", [], route('inventory.purchases'));
        }

        $from = $purchase->supplier?->name ?? 'a supplier';

        return $this->reply(
            $question,
            "{$reference} received stock from {$from} on ".$purchase->purchased_on?->format('d M Y').' for '.money($purchase->total).'.',
            $purchase->items->map(fn ($item) => ($item->product?->name ?? 'Item').' × '.$item->quantity.' — '.money($item->total))->all(),
            route('inventory.purchases.show', $purchase),
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function period(string $q): array
    {
        $now = now();

        if (str_contains($q, 'yesterday')) {
            $day = $now->copy()->subDay();

            return [$day->copy()->startOfDay(), $day->copy()->endOfDay(), 'yesterday'];
        }

        if ($this->mentions($q, ['today', 'this day'])) {
            return [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'today'];
        }

        if (str_contains($q, 'last week')) {
            $start = $now->copy()->startOfWeek(Carbon::MONDAY)->subWeek();

            return [$start, $start->copy()->endOfWeek(Carbon::SUNDAY), 'last week'];
        }

        if (str_contains($q, 'last month')) {
            $start = $now->copy()->subMonthNoOverflow()->startOfMonth();

            return [$start, $start->copy()->endOfMonth(), 'last month'];
        }

        if (str_contains($q, 'month')) {
            return [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), 'this month'];
        }

        if (preg_match('/\b30 days\b/', $q)) {
            return [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), 'the last 30 days'];
        }

        return [$now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfDay(), 'this week'];
    }

    private function mentionedProducts(string $q): Collection
    {
        $tokens = array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $q) ?: [],
            fn (string $word) => strlen($word) >= 3 && ! in_array($word, $this->stopWords(), true),
        ));

        if ($tokens === []) {
            return collect();
        }

        return Product::query()->orderBy('name')->get()->filter(function (Product $product) use ($tokens) {
            $words = array_filter(preg_split('/[^a-z0-9]+/', strtolower($product->name.' '.$product->sku.' '.($product->model ?? ''))) ?: []);

            foreach ($tokens as $token) {
                if (in_array($token, $words, true)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * @param  list<string>  $needles
     */
    private function mentions(string $q, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($q, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function imei(string $q): ?string
    {
        if (preg_match('/\b(\d{15})\b/', $q, $match)) {
            return $match[1];
        }

        return null;
    }

    private function normalize(string $question): string
    {
        $q = strtolower(trim($question));

        return preg_replace('/\s+/', ' ', $q) ?? $q;
    }

    /**
     * @param  list<string>  $lines
     * @return array{question: string, answer: string, lines: list<string>, url: ?string}
     */
    private function reply(string $question, string $answer, array $lines = [], ?string $url = null): array
    {
        return [
            'question' => $question,
            'answer' => $answer,
            'lines' => $lines,
            'url' => $url,
        ];
    }

    /**
     * @return list<string>
     */
    private function stopWords(): array
    {
        return [
            'the', 'for', 'this', 'that', 'week', 'today', 'yesterday', 'month', 'total', 'sales', 'sale',
            'sold', 'product', 'products', 'stock', 'how', 'many', 'much', 'what', 'made', 'show', 'tell',
            'about', 'from', 'with', 'and', 'all', 'shop', 'shops', 'branch', 'item', 'items', 'was', 'were',
            'have', 'has', 'did', 'does', 'our', 'any', 'please', 'last', 'days',
        ];
    }
}
