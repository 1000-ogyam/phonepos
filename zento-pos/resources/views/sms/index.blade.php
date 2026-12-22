@extends('layouts.app')
@section('title', 'SMS')
@section('content')
    <x-page-header title="SMS" subtitle="Sale texts to the admin. Each sent text uses {{ money($unitCost) }} from the SMS balance.">
        <form method="POST" action="{{ route('sms.test') }}">
            @csrf
            <button class="btn-secondary">Send test text</button>
        </form>
    </x-page-header>

    <section class="mb-4 grid gap-3 sm:grid-cols-3">
        <x-card>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">SMS left</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($credits) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ money($value) }} at {{ money($unitCost) }} each</p>
        </x-card>
        <x-card>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Sent today</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($usedToday) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($usedTotal) }} sent in total</p>
        </x-card>
        <x-card>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Spent on texts</p>
            <p class="mt-1 text-2xl font-semibold">{{ money($spentTotal) }}</p>
            <p class="mt-1 text-sm text-slate-500">Counted only when a text is accepted</p>
        </x-card>
    </section>

    @if ($credits < 1)
        <x-card class="mb-4">
            <p class="text-sm text-slate-700">The SMS balance is finished. Buy more so the admin keeps getting a text after each sale. Sales still complete while texts are paused.</p>
        </x-card>
    @elseif ($credits <= 20)
        <x-card class="mb-4">
            <p class="text-sm text-slate-700">Only {{ number_format($credits) }} SMS left. Buy more soon so sale texts keep going. The admin phone also gets a text when the balance is low.</p>
        </x-card>
    @endif

    <x-card>
        <h2 class="text-sm font-medium">Buy SMS</h2>
        <p class="mt-1 text-sm text-slate-600">Pay with Paystack. {{ money($unitCost) }} buys one text. The smallest purchase is 20 SMS.</p>
        @if (! $paystackReady)
            <p class="mt-3 text-sm text-amber-700">Paystack is not ready for this shop yet.</p>
        @endif
        <p id="sms-buy-error" class="mt-3 hidden text-sm text-rose-600"></p>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ([100, 200, 500, 1000] as $pack)
                <button type="button" class="btn-secondary" data-sms-buy="{{ $pack }}" @disabled(! $paystackReady)>{{ $pack }} SMS · {{ money($pack * $unitCost) }}</button>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap items-end gap-2">
            <div>
                <label class="text-sm font-medium" for="sms_count">Other amount</label>
                <input id="sms_count" type="number" min="20" max="20000" value="{{ old('sms_count', 100) }}" class="mt-1 w-32 rounded-lg border-slate-300 text-sm">
            </div>
            <button type="button" class="btn-primary" data-sms-buy="custom" @disabled(! $paystackReady)>Pay with Paystack</button>
        </div>
    </x-card>

    <x-card class="mt-4 overflow-x-auto p-0">
        <div class="border-b px-4 py-3">
            <h2 class="text-sm font-medium">SMS usage</h2>
        </div>
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th>When</th>
                    <th>Receipt</th>
                    <th>Status</th>
                    <th>Cost</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($usages as $usage)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ local_dt($usage->created_at) }}</td>
                        <td class="px-4 py-3">{{ $usage->receipt_no ?: 'Test or other' }}</td>
                        <td class="px-4 py-3">{{ $usage->status === 'no_credit' ? 'No credit' : ucfirst($usage->status) }}</td>
                        <td class="px-4 py-3">{{ money($usage->cost) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-sm text-slate-500">No texts have been sent from this shop wallet yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $usages->links() }}</div>

    <x-card class="mt-4 overflow-x-auto p-0">
        <div class="border-b px-4 py-3">
            <h2 class="text-sm font-medium">SMS purchases</h2>
        </div>
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th>When</th>
                    <th>SMS</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ local_dt($purchase->paid_at ?: $purchase->created_at) }}</td>
                        <td class="px-4 py-3">{{ number_format($purchase->sms_count) }}</td>
                        <td class="px-4 py-3">{{ money($purchase->amount) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($purchase->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-sm text-slate-500">No SMS purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection
@push('scripts')
<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
    (() => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const errorBox = document.getElementById('sms-buy-error');
        const showError = (message) => {
            if (!errorBox) return;
            errorBox.textContent = message;
            errorBox.classList.remove('hidden');
        };
        const post = async (url, body) => {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || 'Paystack could not start this payment.');
            }
            return data;
        };
        const buy = async (count) => {
            showError('');
            if (!window.PaystackPop) {
                showError('Paystack could not load. Refresh the page and try again.');
                return;
            }
            try {
                const payment = await post(@json(route('sms.buy')), { sms_count: count });
                const popup = new PaystackPop();
                popup.resumeTransaction(payment.access_code, {
                    onSuccess: async (transaction) => {
                        try {
                            const result = await post(@json(route('sms.paystack.confirm')), {
                                reference: transaction.reference || payment.reference,
                            });
                            window.location = result.redirect;
                        } catch (error) {
                            showError(error.message);
                        }
                    },
                    onCancel: () => {},
                    onError: (error) => showError(error?.message || 'Paystack could not open the payment popup.'),
                });
            } catch (error) {
                showError(error.message);
            }
        };
        document.querySelectorAll('[data-sms-buy]').forEach((button) => {
            button.addEventListener('click', () => {
                const custom = document.getElementById('sms_count');
                const count = button.dataset.smsBuy === 'custom' ? Number(custom?.value || 0) : Number(button.dataset.smsBuy);
                buy(count);
            });
        });
    })();
</script>
@endpush
