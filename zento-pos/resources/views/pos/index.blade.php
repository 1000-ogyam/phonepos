@extends('layouts.app')
@section('title', 'POS')
@section('body-class', 'pos-terminal')
@section('content')
    <header class="flex h-12 shrink-0 items-center gap-2 bg-navy-800 px-3 text-white">
        <a href="{{ route('dashboard') }}" class="rounded-md p-1 hover:bg-white/10" aria-label="Back to dashboard">
            <x-icon name="chevron-left" />
        </a>
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold leading-tight">Point of sale</p>
            <p class="truncate text-xs text-navy-100">{{ $branchName ? 'Selling from '.$branchName : 'Choose a branch' }} · {{ now()->format('d M Y') }}</p>
        </div>
        <div class="ml-auto flex items-center gap-1.5">
            <a href="{{ route('sales.index') }}" class="rounded-md bg-white/15 px-2.5 py-1 text-xs hover:bg-white/25">{{ auth()->user()->isOwner() ? 'Receipts' : 'My sales' }}</a>
            @if ($switchBranches->isNotEmpty())
                <form method="POST" action="{{ route('branch.switch') }}">
                    @csrf
                    <label for="pos-branch" class="sr-only">Branch</label>
                    <select id="pos-branch" name="branch_id" class="max-w-[9rem] rounded-md border-0 bg-navy-900 py-1 text-xs text-white focus:ring-white/40" onchange="this.form.submit()">
                        <option value="" @selected(! $branchId)>All branches</option>
                        @foreach ($switchBranches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </header>

    @if ($needsBranch)
        <div class="p-4">
            <x-card>
                <p class="text-sm text-slate-600">Select a branch in the bar above before selling. Stock and receipts are stored against that shop.</p>
            </x-card>
        </div>
    @else
        <div class="flex min-h-0 flex-1 flex-col" x-data="posScreen(@js(['customers' => $customers, 'catalog' => $catalog, 'taxRate' => $taxRate, 'searchUrl' => route('pos.search'), 'customerUrl' => route('pos.customers'), 'checkoutUrl' => route('pos.checkout'), 'branchId' => $branchId]))" x-init="loadHolds(); pending = offlineQueue().length; window.addEventListener('online', () => flushOffline()); flushOffline(); $nextTick(() => $refs.search.focus())">
        <form method="POST" action="{{ route('pos.checkout') }}" x-ref="checkout" class="pos-stage flex min-h-0 flex-1 flex-col gap-2 overflow-hidden p-2 lg:grid lg:grid-cols-[minmax(0,1fr)_26rem] lg:grid-rows-1" data-step="products" :data-step="step" @submit.prevent="completeSale($event)">
            @csrf
            <input type="hidden" name="items_json" x-ref="items">
            <div class="pos-products flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
                <x-form-errors />
                <div class="pos-toolbar shrink-0 rounded-xl bg-white p-2 shadow-sm ring-1 ring-slate-200/70">
                    <div class="flex items-center gap-2">
                        <label for="pos-search" class="sr-only">Search products or SKU</label>
                        <input id="pos-search" x-ref="search" x-model="query" @input="onQuery" @keydown.enter.prevent="searchNow" type="search" autocomplete="off" placeholder="Search products or SKU..." class="block h-9 w-full rounded-lg border-slate-200 text-sm shadow-none focus:border-navy-700 focus:ring-navy-700">
                        <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" x-show="query" @click="query = ''; results = []; page = 1" aria-label="Clear search">×</button>
                        <div class="flex shrink-0 rounded-xl bg-slate-100 p-1" role="group" aria-label="Product layout">
                            <button type="button" class="rounded-lg p-1.5" :class="view === 'grid' ? 'bg-white text-navy-800 shadow-sm' : 'text-slate-500'" @click="setView('grid')" aria-label="Grid">
                                <x-icon name="grid" />
                            </button>
                            <button type="button" class="rounded-lg p-1.5" :class="view === 'list' ? 'bg-white text-navy-800 shadow-sm' : 'text-slate-500'" @click="setView('list')" aria-label="List">
                                <x-icon name="list" />
                            </button>
                        </div>
                    </div>
                    <div class="mt-1.5 flex gap-1 overflow-x-auto" role="tablist" aria-label="Categories">
                        <button type="button" role="tab" class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold" :class="category === 'all' ? 'bg-navy-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" :aria-selected="category === 'all'" @click="setCategory('all')">All</button>
                        <template x-for="row in categories" :key="row.name">
                            <button type="button" role="tab" class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold" :class="category === row.name ? 'bg-navy-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" :aria-selected="category === row.name" @click="setCategory(row.name)">
                                <span x-text="row.name"></span>
                                <span class="ml-1 opacity-70" x-text="row.count"></span>
                            </button>
                        </template>
                    </div>
                    <p class="mt-2 px-1 text-sm" :class="messageTone === 'ok' ? 'text-navy-800' : 'text-rose-600'" x-show="message" x-text="message"></p>
                    <p class="mt-2 px-1 text-sm text-amber-800" x-show="pending" x-cloak>
                        <span x-text="pending"></span> sale<span x-show="pending !== 1">s</span> saved on this till.
                        <button type="button" class="font-semibold text-navy-800" @click="flushOffline(true)">Send now</button>
                    </p>
                    <div class="mt-2" x-show="picker" x-cloak>
                        <div class="mb-2 flex items-center justify-between gap-2 px-1">
                            <p class="text-sm font-medium text-slate-800">Choose an IMEI · <span x-text="picker?.name"></span></p>
                            <button type="button" class="text-xs text-slate-500" @click="picker = null">Close</button>
                        </div>
                        <div class="grid max-h-36 grid-cols-1 gap-1 overflow-y-auto sm:grid-cols-2">
                            <template x-for="unit in (picker?.units || [])" :key="unit.id">
                                <button type="button" class="rounded-lg bg-navy-50 px-2 py-1.5 text-left font-mono text-xs text-navy-900 ring-1 ring-navy-100" @click="addUnit(picker, unit)" x-text="unit.imei"></button>
                            </template>
                        </div>
                    </div>
                    <ul class="mt-2 divide-y divide-slate-100" x-show="results.length" x-cloak>
                        <template x-for="item in results" :key="item.key">
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium" x-text="item.name"></p>
                                    <p class="truncate text-xs text-slate-500"><span x-text="item.sku"></span><span x-show="item.imei"> · <span x-text="item.imei"></span></span></p>
                                </div>
                                <button type="button" class="shrink-0 rounded-lg bg-navy-800 px-2.5 py-1 text-sm text-white disabled:opacity-40" :disabled="!item.available" @click="add(item)">Add</button>
                            </li>
                        </template>
                    </ul>
                </div>

                <div x-show="view === 'grid'" class="pos-catalog mt-2 grid min-h-0 flex-1 grid-cols-4 content-start gap-2 overflow-y-auto">
                    <template x-for="item in pageItems" :key="item.product_id">
                        <button type="button" class="pos-card relative flex flex-col rounded-xl bg-white p-2 text-left shadow-sm ring-1 disabled:opacity-50" :class="inCart(item) ? 'ring-navy-600' : 'ring-slate-200/80'" :disabled="item.on_hand < 1" @click="addCatalog(item)">
                            <span class="pos-card-stock absolute right-2 top-2 z-10 min-w-[1.25rem] rounded-full px-1.5 text-center text-xs font-semibold leading-5" :class="item.on_hand < 1 ? 'bg-rose-600 text-white' : 'bg-white text-slate-700 shadow-sm'" x-text="item.on_hand"></span>
                            <img x-show="item.image" :src="item.image || ''" alt="" class="pos-card-media h-14 w-full rounded-lg object-cover">
                            <span x-show="!item.image" class="pos-card-media flex h-14 items-center justify-center rounded-lg bg-navy-50 text-base font-bold text-navy-800" x-text="(item.name || '?').slice(0, 1)"></span>
                            <span class="pos-card-name mt-1.5 truncate text-sm font-semibold leading-tight text-slate-900" x-text="item.name"></span>
                            <span class="pos-card-sku truncate text-xs leading-tight text-slate-400" x-text="item.sku"></span>
                            <span class="pos-card-price mt-0.5 text-sm font-bold leading-tight text-navy-800" x-text="money(item.unit_price)"></span>
                        </button>
                    </template>
                </div>
                <div x-show="view === 'list'" x-cloak class="pos-catalog mt-2 min-h-0 flex-1 overflow-y-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200/70">
                    <template x-for="item in pageItems" :key="'list-' + item.product_id">
                        <button type="button" class="flex w-full items-center gap-2 border-t border-slate-100 px-2 py-1 text-left first:border-t-0 hover:bg-navy-50/40 disabled:opacity-45" :disabled="item.on_hand < 1" @click="addCatalog(item)">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold" x-text="item.name"></span>
                                <span class="block truncate text-xs text-slate-400" x-text="item.sku"></span>
                            </span>
                            <span class="text-xs font-semibold" :class="item.on_hand < 1 ? 'text-rose-600' : 'text-slate-500'" x-text="item.on_hand"></span>
                            <span class="pos-list-price w-24 text-right text-sm font-bold text-navy-800" x-text="money(item.unit_price)"></span>
                        </button>
                    </template>
                </div>
                <p class="mt-2 text-xs text-slate-500" x-show="filtered.length === 0 && results.length === 0">Nothing matches that search.</p>
                <div class="pos-pager mt-1.5 flex shrink-0 flex-wrap items-center justify-between gap-2 text-xs text-slate-500" x-show="filtered.length > perPage">
                    <p x-text="'Showing ' + pageStart + '–' + pageEnd + ' of ' + filtered.length"></p>
                    <div class="flex items-center gap-1 rounded-full bg-white p-1 shadow-sm ring-1 ring-slate-200/70">
                        <button type="button" class="rounded-full px-3 py-1 text-xs font-semibold text-slate-600 disabled:opacity-40" :disabled="currentPage <= 1" @click="page = currentPage - 1">Previous</button>
                        <span class="px-2 text-xs font-medium text-slate-500" x-text="currentPage + ' / ' + pageCount"></span>
                        <button type="button" class="rounded-full bg-navy-800 px-3 py-1 text-xs font-semibold text-white disabled:opacity-40" :disabled="currentPage >= pageCount" @click="page = currentPage + 1">Next</button>
                    </div>
                </div>
            </div>

            <button type="button" class="pos-float-bar pos-mobile-only" @click="step = 'checkout'">
                <span>Checkout</span>
                <span x-text="cart.length + (cart.length === 1 ? ' item' : ' items') + ' · ' + money(total)"></span>
            </button>
            <button type="button" class="pos-checkout-backdrop pos-mobile-only" @click="step = 'products'" aria-label="Close checkout"></button>

            <div x-ref="cart" class="pos-checkout min-h-0 flex-1 overflow-hidden">
                <div class="flex h-full min-h-0 flex-col overflow-hidden rounded-xl bg-white p-2.5 shadow-sm ring-1 ring-slate-200/70">
                    <div class="pos-sheet-handle pos-mobile-only" aria-hidden="true"></div>
                    <div class="pos-mobile-only mb-1.5 flex items-center justify-between gap-2">
                        <button type="button" class="text-sm font-semibold text-navy-800" @click="step = 'products'">Back to products</button>
                        <span class="text-xs font-semibold text-slate-500" x-text="cart.length + (cart.length === 1 ? ' item' : ' items')"></span>
                    </div>
                    <p class="mb-1.5 px-0.5 text-sm" :class="messageTone === 'ok' ? 'text-navy-800' : 'text-rose-600'" x-show="message" x-text="message"></p>
                    <div class="flex shrink-0 items-center justify-between gap-2">
                        <h2 class="flex items-center gap-1.5 text-sm font-semibold text-slate-900">
                            <x-icon name="cart" />
                            Shopping cart
                            <span class="rounded-full bg-navy-50 px-2 py-0.5 text-xs font-semibold text-navy-800" x-show="cart.length" x-text="cart.length"></span>
                        </h2>
                        <button type="button" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-200" @click="holdsOpen = !holdsOpen">
                            Hold orders <span x-show="holds.length" x-text="'(' + holds.length + ')'"></span>
                        </button>
                    </div>
                    <div class="mt-2 rounded-lg bg-slate-50 p-2" x-show="holdsOpen" x-cloak>
                        <p class="text-xs text-slate-500" x-show="holds.length === 0">No held sales.</p>
                        <template x-for="held in holds" :key="held.id">
                            <div class="mt-1 flex items-center justify-between gap-2 text-sm">
                                <button type="button" class="min-w-0 truncate text-left text-navy-800" @click="resumeHold(held.id)" x-text="held.lines + (held.lines === 1 ? ' line' : ' lines') + ' · ' + money(held.total)"></button>
                                <button type="button" class="text-xs text-rose-600" @click="dropHold(held.id)">Drop</button>
                            </div>
                        </template>
                    </div>
                    <label class="mt-1.5 block shrink-0 text-xs font-medium text-slate-500" for="customer-search">Customer</label>
                    <div class="mt-0.5 grid shrink-0 grid-cols-2 gap-1">
                    <input id="customer-search" type="search" placeholder="Name or phone..." class="w-full rounded-md border-slate-200 text-xs focus:border-navy-700 focus:ring-navy-700" @input="searchCustomers($event.target.value)">
                    <select id="customer_id" name="customer_id" class="w-full rounded-md border-slate-200 text-xs" x-model="customerId">
                        <option value="">Walk-in</option>
                        <template x-for="customer in customers" :key="customer.id">
                            <option :value="customer.id" x-text="customer.name + (customer.phone ? ' · ' + customer.phone : '')"></option>
                        </template>
                    </select>
                    </div>

                    <div class="pos-checkout-scroll">
                    <div class="pos-cart-empty mt-1.5 flex min-h-0 flex-1 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 px-2 py-2 text-center" x-show="cart.length === 0">
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Your cart is empty</p>
                            <p class="text-xs text-slate-400">Tap a product to add it.</p>
                        </div>
                    </div>
                    <ul class="pos-cart-list mt-1.5 min-h-0 flex-1 space-y-1 overflow-y-auto" x-show="cart.length">
                        <template x-for="(line, index) in cart" :key="line.key">
                            <li class="rounded-lg bg-slate-50 px-2 py-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium" x-text="line.name"></p>
                                        <p class="truncate font-mono text-[11px] text-slate-400" x-show="line.imei" x-text="line.imei"></p>
                                    </div>
                                    <button type="button" class="text-xs text-rose-600" @click="cart.splice(index, 1)">Remove</button>
                                </div>
                                <div class="mt-1 grid grid-cols-3 gap-1">
                                    <label class="text-xs text-slate-500">Qty
                                        <input type="number" min="1" class="mt-0.5 w-full rounded-md border-slate-200 text-xs" x-model.number="line.qty" :max="line.track_type === 'imei' ? 1 : line.on_hand" :readonly="line.track_type === 'imei'">
                                    </label>
                                    <label class="text-xs text-slate-500">Price
                                        <input type="number" min="0" step="0.01" class="mt-0.5 w-full rounded-md border-slate-200 text-xs" x-model.number="line.unit_price">
                                    </label>
                                    <label class="text-xs text-slate-500">Discount
                                        <input type="number" min="0" step="0.01" class="mt-0.5 w-full rounded-md border-slate-200 text-xs" x-model.number="line.discount">
                                    </label>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-1.5 flex shrink-0 items-center justify-between rounded-lg bg-navy-50 px-2 py-1">
                        <span class="text-xs font-medium text-navy-800">Total</span>
                        <span class="text-base font-bold text-navy-900" x-text="money(total)"></span>
                    </div>
                    <div class="mt-1 shrink-0 space-y-0.5 text-xs text-slate-500">
                        <div class="flex justify-between"><span>Subtotal</span><span x-text="money(subtotal)"></span></div>
                        <label class="flex items-center justify-between gap-2">Discount
                            <input type="number" name="order_discount" min="0" step="0.01" class="w-20 rounded-md border-slate-200 text-xs" x-model.number="orderDiscount">
                        </label>
                        <div class="flex justify-between" x-show="tax > 0"><span>Tax</span><span x-text="money(tax)"></span></div>
                    </div>
                    <input type="text" name="reference" placeholder="Reference" class="mt-1 w-full rounded-md border-slate-200 text-xs">
                    <input type="text" name="notes" placeholder="Note" class="mt-1 w-full rounded-md border-slate-200 text-xs">
                    </div>

                    <div class="pos-pay mt-1.5 shrink-0">
                    <div class="grid grid-cols-3 gap-1">
                        @foreach ($methods as $method)
                            <label class="flex cursor-pointer items-center justify-center rounded-md px-1 py-2 text-xs font-semibold" :class="paymentMethod === '{{ $method }}' ? 'bg-navy-800 text-white' : 'bg-slate-100 text-slate-700'">
                                <input type="radio" class="sr-only" name="payment_method" value="{{ $method }}" x-model="paymentMethod">
                                {{ ucfirst($method) }}
                            </label>
                        @endforeach
                    </div>
                    <label class="mt-1 flex shrink-0 cursor-pointer items-center gap-1.5 text-xs text-slate-600">
                        <input type="radio" name="payment_method" value="split" x-model="paymentMethod"> Split payment
                    </label>
                    <div class="mt-1 shrink-0" x-show="paymentMethod !== 'split'">
                        <label class="text-xs text-slate-500">Amount received
                            <input type="number" name="tendered" min="0" step="0.01" class="mt-0.5 w-full rounded-md border-slate-200 text-xs" x-model="tendered">
                        </label>
                        <p class="text-xs text-navy-800" x-show="change > 0">Change <span x-text="money(change)"></span></p>
                    </div>
                    <div class="mt-2 space-y-2" x-show="paymentMethod === 'split'" x-cloak>
                        <template x-for="(row, index) in split" :key="index">
                            <div class="grid grid-cols-3 gap-2">
                                <select class="rounded-lg border-slate-200 text-sm" :name="'payments['+index+'][method]'" x-model="row.method">
                                    <option value="cash">Cash</option>
                                    <option value="momo">Momo</option>
                                    <option value="card">Card</option>
                                </select>
                                <input type="number" min="0" step="0.01" class="rounded-lg border-slate-200 text-sm" :name="'payments['+index+'][amount]'" x-model="row.amount" placeholder="Amount">
                                <input type="text" class="rounded-lg border-slate-200 text-sm" :name="'payments['+index+'][reference]'" x-model="row.reference" placeholder="Ref">
                            </div>
                        </template>
                    </div>
                    </div>
                    <div class="mt-1.5 grid shrink-0 grid-cols-2 gap-1.5">
                        <button type="button" class="rounded-lg bg-amber-500 py-2 text-sm font-semibold text-white hover:bg-amber-400 disabled:opacity-40" :disabled="cart.length === 0" @click="holdCart()">Hold</button>
                        <button type="submit" class="rounded-lg bg-navy-800 py-2 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60" :disabled="busy">Complete sale</button>
                    </div>
                </div>
            </div>
        </form>
        <div id="pos-receipt" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4" x-show="receiptOpen" x-cloak :class="receiptOpen ? 'pos-receipt-open' : ''">
            <div class="my-4 w-full max-w-sm">
                <div class="no-print mb-2 flex justify-end gap-2">
                    <button type="button" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm" @click="window.print()">Print</button>
                    <button type="button" class="rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white" @click="closeReceipt()">New sale</button>
                </div>
                <div class="receipt-sheet rounded-xl bg-white px-4 py-5 shadow-lg" x-html="receiptHtml"></div>
            </div>
        </div>
        </div>
    @endif
@endsection
@push('scripts')
<script>
function posScreen(config) {
    const round = (n) => Math.round((Number(n) + Number.EPSILON) * 100) / 100;
    return {
        step: 'products',
        query: '',
        results: [],
        catalog: config.catalog || [],
        cart: [],
        picker: null,
        page: 1,
        perPage: 12,
        category: 'all',
        view: localStorage.getItem('zento.pos.view') === 'list' ? 'list' : 'grid',
        holds: [],
        holdsOpen: false,
        busy: false,
        pending: 0,
        flushing: false,
        messageTone: 'bad',
        offlineKey: 'zento.pos.offline.' + (config.branchId || 'none'),
        receiptOpen: false,
        receiptHtml: '',
        holdKey: 'zento.pos.holds.' + (config.branchId || 'none'),
        customers: config.customers,
        customerId: '',
        paymentMethod: 'cash',
        tendered: '',
        orderDiscount: 0,
        split: [{ method: 'cash', amount: '' }, { method: 'momo', amount: '' }],
        message: '',
        timer: null,
        money(value) {
            return 'GH₵ ' + round(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        setView(mode) {
            this.view = mode;
            localStorage.setItem('zento.pos.view', mode);
        },
        setCategory(name) {
            this.category = name;
            this.page = 1;
        },
        inCart(item) {
            return this.cart.some((line) => line.product_id === item.product_id);
        },
        get categories() {
            const counts = {};
            for (const item of this.catalog) {
                if (!item.category) continue;
                counts[item.category] = (counts[item.category] || 0) + 1;
            }
            return Object.keys(counts).sort().map((name) => ({ name, count: counts[name] }));
        },
        get digits() {
            return this.query.replace(/\D/g, '').length;
        },
        get filtered() {
            let items = this.catalog;
            if (this.category !== 'all') {
                items = items.filter((item) => item.category === this.category);
            }
            const term = this.query.trim().toLowerCase();
            if (!term || this.digits >= 8) {
                return this.digits >= 8 ? [] : items;
            }
            return items.filter((item) => {
                return [item.name, item.model, item.brand, item.category, item.sku, item.barcode].filter(Boolean).join(' ').toLowerCase().includes(term);
            });
        },
        get pageCount() {
            return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
        },
        get currentPage() {
            return Math.min(this.page, this.pageCount);
        },
        get pageItems() {
            const start = (this.currentPage - 1) * this.perPage;
            return this.filtered.slice(start, start + this.perPage);
        },
        get pageStart() {
            return this.filtered.length ? (this.currentPage - 1) * this.perPage + 1 : 0;
        },
        get pageEnd() {
            return Math.min(this.currentPage * this.perPage, this.filtered.length);
        },
        get subtotal() {
            return round(this.cart.reduce((sum, line) => sum + (Number(line.unit_price) * Number(line.qty)) - Number(line.discount || 0), 0));
        },
        get tax() {
            const base = Math.max(0, this.subtotal - Number(this.orderDiscount || 0));
            return round(base * (Number(config.taxRate) / 100));
        },
        get total() {
            return round(Math.max(0, this.subtotal - Number(this.orderDiscount || 0)) + this.tax);
        },
        get change() {
            if (this.paymentMethod !== 'cash' || this.tendered === '') return 0;
            return Math.max(0, round(Number(this.tendered) - this.total));
        },
        onQuery() {
            this.page = 1;
            this.picker = null;
            this.queueSearch();
        },
        queueSearch() {
            clearTimeout(this.timer);
            if (this.digits < 8) {
                this.results = [];
                return;
            }
            this.timer = setTimeout(() => this.searchNow(), 220);
        },
        async searchNow() {
            if (this.digits < 8) return;
            const response = await fetch(config.searchUrl + '?q=' + encodeURIComponent(this.query), { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            this.results = data.results || [];
            if (this.results.length === 1 && this.results[0].available && this.query.replace(/\D/g, '').length >= 14) {
                this.add(this.results[0]);
                this.query = '';
                this.results = [];
            }
        },
        addCatalog(item) {
            this.message = '';
            if (item.on_hand < 1) {
                this.message = 'Out of stock at this branch.';
                return;
            }
            if (item.track_type === 'imei') {
                const left = (item.units || []).filter((unit) => !this.cart.some((line) => line.product_unit_id === unit.id));
                if (!left.length) {
                    this.message = item.more ? 'Scan the IMEI to add it.' : 'Every listed IMEI is already in the cart.';
                    return;
                }
                if (left.length === 1) {
                    this.addUnit(item, left[0]);
                    return;
                }
                this.picker = { ...item, units: left };
                return;
            }
            const existing = this.cart.find((line) => !line.product_unit_id && line.product_id === item.product_id);
            if (existing) {
                if (existing.qty < item.on_hand) existing.qty += 1;
                else this.message = 'That is all the stock on hand.';
                return;
            }
            this.cart.push(this.lineFrom(item, null));
        },
        addUnit(item, unit) {
            this.message = '';
            if (this.cart.some((line) => line.product_unit_id === unit.id)) {
                this.message = 'That IMEI is already in the cart.';
                return;
            }
            this.cart.push(this.lineFrom(item, unit));
            this.picker = null;
        },
        lineFrom(item, unit) {
            return {
                key: item.product_id + '-' + (unit ? unit.id : 'qty'),
                product_id: item.product_id,
                product_unit_id: unit ? unit.id : null,
                name: item.name,
                sku: item.sku,
                track_type: item.track_type,
                unit_price: item.unit_price,
                imei: unit ? unit.imei : null,
                on_hand: item.on_hand,
                qty: 1,
                discount: 0,
            };
        },
        add(item) {
            this.message = '';
            if (!item.available) { this.message = item.hint || 'That item cannot be sold.'; return; }
            if (item.product_unit_id && this.cart.some((line) => line.product_unit_id === item.product_unit_id)) {
                this.message = 'That IMEI is already in the cart.';
                return;
            }
            const existing = this.cart.find((line) => !line.product_unit_id && line.product_id === item.product_id);
            if (existing && item.track_type !== 'imei') {
                if (existing.qty < item.on_hand) existing.qty += 1;
                return;
            }
            this.cart.push({ ...item, qty: 1, discount: 0 });
        },
        loadHolds() {
            try { this.holds = JSON.parse(localStorage.getItem(this.holdKey) || '[]'); }
            catch (error) { this.holds = []; }
        },
        persistHolds() {
            localStorage.setItem(this.holdKey, JSON.stringify(this.holds));
        },
        holdCart() {
            if (!this.cart.length) return;
            this.holds.unshift({
                id: Date.now(),
                lines: this.cart.length,
                total: this.total,
                cart: JSON.parse(JSON.stringify(this.cart)),
                customerId: this.customerId,
                orderDiscount: this.orderDiscount,
            });
            this.cart = [];
            this.customerId = '';
            this.orderDiscount = 0;
            this.persistHolds();
            this.holdsOpen = true;
            this.step = 'products';
        },
        resumeHold(id) {
            const held = this.holds.find((row) => row.id === id);
            if (!held) return;
            if (this.cart.length) this.holdCart();
            this.holds = this.holds.filter((row) => row.id !== id);
            this.cart = held.cart;
            this.customerId = held.customerId || '';
            this.orderDiscount = held.orderDiscount || 0;
            this.persistHolds();
            this.holdsOpen = false;
        },
        dropHold(id) {
            this.holds = this.holds.filter((row) => row.id !== id);
            this.persistHolds();
        },
        async searchCustomers(term) {
            const response = await fetch(config.customerUrl + '?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            this.customers = data.customers || [];
        },
        applySoldStock() {
            for (const line of this.cart) {
                const item = this.catalog.find((row) => row.product_id === line.product_id);
                if (!item) continue;
                item.on_hand = Math.max(0, Number(item.on_hand) - Number(line.qty || 1));
                if (line.product_unit_id) {
                    item.units = (item.units || []).filter((unit) => unit.id !== line.product_unit_id);
                }
            }
        },
        closeReceipt() {
            this.receiptOpen = false;
            this.receiptHtml = '';
            this.step = 'products';
            this.$nextTick(() => this.$refs.search?.focus());
        },
        offlineQueue() {
            try { return JSON.parse(localStorage.getItem(this.offlineKey) || '[]'); }
            catch (error) { return []; }
        },
        saveOffline(rows) {
            localStorage.setItem(this.offlineKey, JSON.stringify(rows));
            this.pending = rows.length;
        },
        newClientRef() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }
            return 'off-' + Date.now() + '-' + Math.random().toString(16).slice(2);
        },
        hiddenField(form, name, value) {
            let field = form.querySelector('[name="' + name + '"]');
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = name;
                form.appendChild(field);
            }
            field.value = value;
            return field;
        },
        parkSale(form, clientRef) {
            const entries = {};
            new FormData(form).forEach((value, key) => {
                if (typeof value === 'string' && key !== '_token') entries[key] = value;
            });
            entries.client_ref = clientRef;
            entries.sold_at = new Date().toISOString();
            const rows = this.offlineQueue().filter((row) => row.clientRef !== clientRef);
            rows.push({ clientRef, entries });
            this.saveOffline(rows);
            this.applySoldStock();
            this.cart = [];
            this.orderDiscount = 0;
            this.tendered = '';
            this.customerId = '';
            this.messageTone = 'ok';
            this.message = 'Saved on this till. It will reach the shop when the connection returns, and the admin will get a text then.';
            this.step = 'products';
        },
        async flushOffline(manual) {
            if (this.flushing) return;
            let rows = this.offlineQueue();
            if (manual) {
                rows = rows.map((row) => ({ clientRef: row.clientRef, entries: row.entries }));
                this.saveOffline(rows);
            }
            this.pending = rows.length;
            if (!rows.length || !navigator.onLine) return;
            this.flushing = true;
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const left = [];
            let stopped = false;
            for (const row of rows) {
                if (stopped || row.error) {
                    left.push(row);
                    continue;
                }
                const body = new FormData();
                Object.entries(row.entries || {}).forEach(([key, value]) => body.append(key, value));
                body.append('_token', token);
                try {
                    const response = await fetch(config.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body,
                    });
                    if (response.status === 419) {
                        left.push(row);
                        this.messageTone = 'bad';
                        this.message = 'Sign in again to send the saved sales.';
                        stopped = true;
                        continue;
                    }
                    if (!response.ok) {
                        let data = {};
                        try { data = await response.json(); } catch (error) { data = {}; }
                        const errors = data.errors ? Object.values(data.errors).flat() : [];
                        row.error = errors[0] || data.message || 'This saved sale was refused.';
                        left.push(row);
                        continue;
                    }
                } catch (error) {
                    left.push(row);
                    stopped = true;
                }
            }
            this.saveOffline(left);
            this.flushing = false;
            const failed = left.find((row) => row.error);
            if (failed) {
                this.messageTone = 'bad';
                this.message = failed.error;
            } else if (!left.length && rows.length) {
                this.messageTone = 'ok';
                this.message = 'Saved sales were sent.';
            }
        },
        async completeSale(event) {
            if (this.busy) return;
            if (this.cart.length === 0) {
                this.messageTone = 'bad';
                this.message = 'Add at least one item.';
                return;
            }
            this.message = '';
            this.$refs.items.value = JSON.stringify(this.cart.map((line) => ({
                product_id: line.product_id,
                product_unit_id: line.product_unit_id,
                qty: line.qty,
                unit_price: line.unit_price,
                discount: line.discount || 0,
            })));
            const clientRef = this.newClientRef();
            this.hiddenField(event.target, 'client_ref', clientRef);
            this.hiddenField(event.target, 'sold_at', new Date().toISOString());
            if (!navigator.onLine) {
                this.parkSale(event.target, clientRef);
                return;
            }
            this.busy = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const response = await fetch(event.target.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(event.target),
                });
                let data = {};
                try { data = await response.json(); } catch (error) { data = {}; }
                if (!response.ok) {
                    const errors = data.errors ? Object.values(data.errors).flat() : [];
                    this.messageTone = 'bad';
                    this.message = errors[0] || data.message || 'The sale could not be completed.';
                    return;
                }
                this.applySoldStock();
                this.cart = [];
                this.orderDiscount = 0;
                this.tendered = '';
                this.customerId = '';
                this.receiptHtml = data.html || '';
                this.receiptOpen = true;
                this.step = 'products';
                this.$nextTick(() => setTimeout(() => window.print(), 250));
            } catch (error) {
                this.parkSale(event.target, clientRef);
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endpush
