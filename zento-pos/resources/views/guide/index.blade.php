@extends('layouts.app')
@section('title', 'Guide')
@section('content')
    @php
        $user = auth()->user();
        $can = fn (string $permission) => $user?->hasPermission($permission) ?? false;
        $tabs = [
            'start' => 'Start',
            'sell' => 'Sell',
            'receipt' => 'Receipt',
            'customer' => 'Customers',
            'imei' => 'IMEI',
            'stock' => 'Stock',
            'money' => 'Money',
            'close' => 'Close',
        ];
    @endphp

    <x-page-header title="How to use ProdeskPOS" subtitle="One topic at a time, from sign-in to the end of the day." />

    <div x-data="{ tab: 'start' }">
        <div class="guide-tabs" role="tablist" aria-label="Guide sections">
            @foreach ($tabs as $id => $label)
                <button type="button" role="tab" :aria-selected="tab === '{{ $id }}'" :class="tab === '{{ $id }}' && 'is-on'" @click="tab = '{{ $id }}'">{{ $label }}</button>
            @endforeach
        </div>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'start'">
            <h2>Sign in and choose the shop</h2>
            <ol class="list-decimal">
                <li>Open the shop address and sign in with your email and password.</li>
                <li>Tick “Keep me signed in” only on a till that stays in the shop.</li>
                <li>The green menu on the left opens each part of the system. Collapse it when you need more room. The shop logo, once uploaded in Settings, replaces the letter mark.</li>
                <li>An owner switches the branch in the top bar. “All branches” is for looking across shops. Selling, stock in, and receipts need one shop selected.</li>
                <li>A cashier, supervisor, accountant, or manager is already tied to their shop and does not switch.</li>
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'sell'" x-cloak>
            <div class="flex flex-wrap items-center gap-2">
                <h2>Sell from the terminal</h2>
                @if ($can('pos.access'))
                    <a href="{{ route('pos.index') }}" class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-800">Open POS</a>
                @endif
            </div>
            <ol class="list-decimal">
                <li>Open POS. If the bar says “Choose a branch”, pick the shop before anything else.</li>
                <li>Search by name or SKU, or tap a category such as Phones or Accessories. The grid shows twelve products at a time.</li>
                <li>Tap a product to add it. A red count means it is out of stock. A green outline means it is already in the cart.</li>
                <li>A phone asks you to choose the IMEI. Accessories add by quantity, up to the stock on hand.</li>
                <li>Type at least eight digits of an IMEI in the search to find that handset. A full IMEI drops it straight into the cart.</li>
                <li>Leave the customer as Walk-in, or search a name or phone and pick them.</li>
                <li>Choose Cash, MoMo, or Card. Split is for two methods on one sale. For cash, type the amount received and the change appears.</li>
                <li>If the connection drops, Complete sale keeps the sale on this till and sends it when the shop is back online. The admin gets a text when that sale is saved.</li>
                <li>On a phone, products stay on screen. Checkout floats at the bottom with the item count and total. Tap it to open the cart, payment, and Complete sale.</li>
                <li>A manager, supervisor, accountant, or cashier sells from the till and opens My Sales for the receipts they recorded. Inventory, purchases, prices, staff, and reports stay with the owner. A sale by anyone other than the owner is always dated today.</li>
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'receipt'" x-cloak>
            <h2>Hold a sale, then print the receipt</h2>
            <ol class="list-decimal">
                <li>Hold parks the current cart so you can serve the next person. It stays on this browser for this shop.</li>
                <li>Open Hold orders and tap the parked sale to bring it back. If the cart already has items, those are held first.</li>
                <li>Complete sale stays on the terminal. The receipt opens on top and the print window follows.</li>
                <li>Check the receipt number, items, IMEI, total, amount received, and change. Print again if the paper fails, then choose New sale.</li>
                <li>The owner opens Receipts for the shop. Everyone else opens My Sales and sees only the sales they recorded. Open one to print or download the PDF.</li>
                @if ($user?->isOwner())
                    <li>If a price or discount was changed on the till, Activity and the receipt keep that history. Open Edit sale to correct the date, customer, items, price, discount, or payment. Staff cannot edit a saved sale.</li>
                @endif
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'customer'" x-cloak>
            <div class="flex flex-wrap items-center gap-2">
                <h2>Customers</h2>
                @if ($can('customers.view'))
                    <a href="{{ route('customers.index') }}" class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-800">Open customers</a>
                @endif
            </div>
            <ol class="list-decimal">
                <li>Add a customer from the Customers page. The list shows each purchase: the phone, IMEI, whether it was straight or installment, the amount, and what they still owe.</li>
                <li>Export downloads the list. Import reads a CSV back into the shop selected in the top bar. If the column names differ, match them first. The same phone updates that customer.</li>
                <li>Search by name, phone, email, receipt number, or an IMEI from one of their sales. A walk-in sale has no customer, so that IMEI will not find a person.</li>
                <li>On the terminal, search that name or phone before you take payment.</li>
                <li>A named customer can pay less than the total and leave a balance. A walk-in cannot.</li>
                <li>Record a later payment from the customer’s page.</li>
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'imei'" x-cloak>
            <div class="flex flex-wrap items-center gap-2">
                <h2>Find a phone by IMEI</h2>
                @if ($can('imei.view'))
                    <a href="{{ route('imei.index') }}" class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-800">IMEI lookup</a>
                @endif
            </div>
            <ol class="list-decimal">
                <li>The IMEI is the number on each handset. Accessories are counted by quantity and do not use one.</li>
                <li>On Products, set Tracking to IMEI when you add a phone. Type the numbers later, when the phones arrive.</li>
                <li>On Inventory, select the shop, open Stock in, and enter each IMEI, one per line. The same number cannot be stocked twice.</li>
                <li>IMEI Lookup shows whether that handset is in stock, sold, with a dealer, transferred, or returned, and which shop it belongs to.</li>
                <li>The receipt for a sold phone prints the IMEI under the item.</li>
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'stock'" x-cloak>
            <h2>Products and stock</h2>
            <ol class="list-decimal">
                <li>On Products, choose Add product. Give it a name, category, cost, and selling price. Profit on that list is the selling price minus the cost. For an accessory, type the stock count on that form. Edit can change that count later. All branches lets you set each shop. Phones still get stock from IMEIs on Stock in.</li>
                <li>Export downloads the product list. Import reads a CSV back in. Columns such as CostPrice, SellingPrice, Stock, MinStock, and Status are recognised. A selected shop receives the Stock count. All branches adds that count to every shop. Stock is added when that product is still at zero in the shop. If the column names differ, match them before the rows are saved. A matching SKU updates that product when the name is the same. A repeated SKU with a different name is saved as its own product.</li>
                <li>Phones are tracked by IMEI. Cables, cases, and other accessories are tracked by quantity. That choice locks after the first stock movement.</li>
                <li>Delete a product only when none are still on hand. Delete a dealer only when they are not still holding phones.</li>
                <li>Inventory shows Total Stocked, Total Sold, Remaining Stock, Stock Value (Cost), Stock Value (Retail), Low Stock Items, and Out of Stock. Phones, Accessories, or All limits the figures.</li>
                <li>Record Movement adds stock. Adjust only corrects a quantity count. Started with is Remaining Stock plus what has been sold.</li>
                <li>Import on Inventory reads a CSV and adds that stock. A selected shop receives the rows. All branches adds quantity stock to every shop. A Branch column can name one shop. A product file can create a missing item and add its Stock count. Phones that already use IMEIs still need IMEIs. A stock count with no IMEIs is added as quantity. Export downloads the stock already on hand.</li>
                <li>Suppliers keeps who you buy from. A purchase adds the stock and the amount owed. A return sends goods back and reduces both the stock and the balance. Payments reduce what the shop still owes.</li>
                <li>Stock History lists every stock change. Receipts lists each delivery with its cost.</li>
                @if ($can('transfers.manage'))
                    <li>Stock transfer sends several products at once. Stock leaves the source shop and arrives at the other shop in the same step.</li>
                @else
                    <li>Moving stock to another shop is a transfer. The owner sends it.</li>
                @endif
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'money'" x-cloak>
            <h2>Cash, MoMo, expenses, and dealers</h2>
            <ol class="list-decimal">
                <li>Momo &amp; Cash is the drawer for the shop. Filter it by day, week, month, year, or all time, and search the entries.</li>
                <li>Momo Sales lists the mobile-money receipts so you can match them to the wallet.</li>
                <li>Expenses are shop costs such as rent, transport, and data. They reduce the net figure on the dashboard. Export and Import use a CSV. An import adds expense rows for the selected shop.</li>
                <li>Export downloads the dealer list. The owner can import a CSV, and a dealer with the same name in that shop is updated.</li>
                @if ($can('dealers.view'))
                    <li>Open a dealer to record phones supplied to them and the payments they send back. The balance is what they still owe.</li>
                @endif
            </ol>
        </section>

        <section class="guide-panel" role="tabpanel" x-show="tab === 'close'" x-cloak>
            <h2>Close the day</h2>
            <ol class="list-decimal">
                <li>The dashboard shows today’s sales, profit, expenses, and the last seven days. Recent activity shows five lines at a time.</li>
                <li>Reports can be limited to one category. On the weekly report, open a day to see only that day’s sales, and use the category filter to limit the figures. Profit summary includes revenue as well as profit.</li>
                <li>Activity lists who signed in and what they changed. Each name shows their role.</li>
                <li>Settings is for the owner: shop name, logo, address, phone, receipt footer, tax, and branches. The name and phone print on every receipt.</li>
                @if ($user?->isOwner())
                    <li>SMS shows how many sale texts are left. Each sent text costs the price on that page, starting at GH₵ 0.05. When 20 or fewer are left, the owner sees a warning and the admin phone gets a text. When the balance is finished, buy more with Paystack. Sales still complete if a text cannot go out.</li>
                @endif
                @if ($user?->isOwner())
                    <li>Empty the shop, also in Settings, removes the sample products, sales, stock, staff, and branches. Your sign-in and shop profile stay. Type EMPTY to confirm.</li>
                @endif
                <li>Sign out from your name in the top bar when you leave the till.</li>
            </ol>
        </section>
    </div>
@endsection
