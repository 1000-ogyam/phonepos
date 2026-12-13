@extends('layouts.app')
@section('title', 'Guide')
@section('content')
    @php
        $user = auth()->user();
        $can = fn (string $permission) => $user?->hasPermission($permission) ?? false;
    @endphp

    <x-page-header title="How to use ProdeskPOS" subtitle="Follow a selling day from sign-in to the receipt. Steps marked for a manager or the owner are hidden from a cashier’s menu." />

    <nav class="mb-4 flex gap-1.5 overflow-x-auto" aria-label="Guide sections">
        @foreach (['start' => 'Start', 'sell' => 'Sell', 'receipt' => 'Receipt', 'customer' => 'Customers', 'imei' => 'IMEI', 'stock' => 'Stock', 'money' => 'Money', 'close' => 'Close the day'] as $id => $label)
            <a href="#{{ $id }}" class="shrink-0 rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200 hover:text-emerald-700">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="space-y-3">
        <section id="start" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">1</span>Sign in and choose the shop</h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Open the shop address and sign in with your email and password.</li>
                <li>Tick “Keep me signed in” only on a till that stays in the shop.</li>
                <li>The green menu on the left opens each part of the system. Collapse it when you need more room.</li>
                <li>An owner can switch the branch in the top bar. “All branches” is for looking across shops. Selling, stock, and receipts need one shop selected.</li>
                <li>A cashier or manager is already tied to their shop and does not switch.</li>
            </ol>
        </section>

        <section id="sell" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">2</span>Sell from the terminal</h2>
                @if ($can('pos.access'))
                    <a href="{{ route('pos.index') }}" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Open POS</a>
                @endif
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Open POS. If the bar says “Choose a branch”, pick the shop before anything else.</li>
                <li>Search by name or SKU, or tap a category such as Phones or Accessories. The grid is four columns, twelve products to a page. Scroll only that grid.</li>
                <li>Tap a product to add it. A red count means it is out of stock and cannot be sold. A green outline means it is already in the cart.</li>
                <li>A phone asks you to choose the IMEI. Accessories add by quantity, and you can raise the quantity in the cart up to the stock on hand.</li>
                <li>Type at least eight digits of an IMEI in the search to find that handset. A full IMEI drops it straight into the cart.</li>
                <li>Leave the customer as Walk-in, or search a name or phone and pick them.</li>
                <li>Change the price or add a line discount only when the shop allows it. An order discount sits under the total.</li>
                <li>Choose Cash, MoMo, or Card. Split is for two methods on one sale. For cash, type the amount received and the change appears.</li>
            </ol>
        </section>

        <section id="receipt" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">3</span>Hold a sale, then print the receipt</h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Hold parks the current cart so you can serve the next person. It stays on this browser for this shop.</li>
                <li>Open Hold orders and tap the parked sale to bring it back. If the cart already has items, those are held first.</li>
                <li>Complete sale stays on the terminal. The receipt opens on top and the print window follows.</li>
                <li>Check the receipt number, items, total, amount received, and change. Print again if the paper fails, then choose New sale.</li>
                <li>Past receipts are under Receipts on the terminal, or POS in the menu. Open one to print or download the PDF.</li>
            </ol>
        </section>

        <section id="customer" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">4</span>Customers</h2>
                @if ($can('customers.manage'))
                    <a href="{{ route('customers.index') }}" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Open customers</a>
                @endif
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Add a customer from the Customers page. The form opens on the list, not a new page.</li>
                <li>On the terminal, search that name or phone before you take payment.</li>
                <li>A named customer can pay less than the total and leave a balance. A walk-in cannot.</li>
                <li>Record a later payment from the customer’s page.</li>
            </ol>
        </section>

        <section id="imei" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">5</span>Find a phone by IMEI</h2>
                @if ($can('imei.view'))
                    <a href="{{ route('imei.index') }}" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">IMEI lookup</a>
                @endif
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Open IMEI Lookup and paste or type the number.</li>
                <li>The result shows whether that handset is in stock, sold, with a dealer, transferred, or returned, and which shop it belongs to.</li>
                <li>The receipt for a sold phone also prints the IMEI under the item.</li>
            </ol>
        </section>

        <section id="stock" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">6</span>Products and stock</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500">Manager and owner</span>
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>On Products, choose Add product. Give it a name, SKU, selling price, and category.</li>
                <li>Phones must be tracked by IMEI. Cables, cases, and other accessories are tracked by quantity. That choice locks after the first stock movement.</li>
                <li>On Inventory, choose Stock in. Pick the shop, then the product.</li>
                <li>For a quantity item, enter how many arrived. For a phone, enter each IMEI. The same IMEI cannot be stocked twice.</li>
                <li>Use Adjust only to correct a quantity count. Do not use it to receive a delivery.</li>
                <li>Open <a href="{{ route('inventory.movements') }}" class="font-medium text-emerald-700">Movements</a> to see every stock in, sale, transfer, adjustment, and dealer movement. <a href="{{ route('inventory.purchases') }}" class="font-medium text-emerald-700">Receipts</a> lists each delivery with its cost.</li>
                <li>Low stock shows on the dashboard and on Inventory. Open it to see what to reorder. Stock value uses the last cost.</li>
                @if ($can('transfers.manage'))
                    <li>To move units to another shop, open <a href="{{ route('transfers.index') }}" class="font-medium text-emerald-700">Stock transfer</a>. You can send several products at once, and stock updates on both shops.</li>
                @else
                    <li>Moving stock to another shop is a transfer. A manager or the owner sends it, and the other shop receives it.</li>
                @endif
            </ol>
        </section>

        <section id="money" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">7</span>Cash, MoMo, expenses, and dealers</h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Momo &amp; Cash is the drawer for the shop: what came in, and what was paid out.</li>
                <li>Momo Sales lists the mobile-money receipts so you can match them to the wallet.</li>
                <li>Expenses are shop costs such as rent, transport, and data. A manager or the owner records them. They reduce the net figure on the dashboard.</li>
                @if ($can('dealers.view'))
                    <li>Open a dealer to record phones supplied to them and the payments they send back. The balance is what they still owe.</li>
                @endif
            </ol>
        </section>

        <section id="close" class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white">8</span>Close the day</h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>The dashboard shows today’s sales, profit, expenses, and the last seven days. It follows the branch selected in the top bar.</li>
                <li>Reports, the weekly report, and the profit summary are for a manager or the owner.</li>
                <li>Activity is the history of who signed in and what they changed.</li>
                <li>Settings is for the owner: shop name, address, phone, receipt footer, tax, and branches. The name and phone print on every receipt.</li>
                <li>Sign out from your name in the top bar when you leave the till.</li>
            </ol>
        </section>
    </div>
@endsection
