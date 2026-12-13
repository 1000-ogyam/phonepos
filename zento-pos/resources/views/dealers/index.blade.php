@extends('layouts.app')
@section('title', 'Dealers')
@section('content')
    <x-page-header title="Dealers" subtitle="Phones out on credit. Balance is the value still with the dealer, minus payments.">
        @if (auth()->user()->hasPermission('dealers.manage'))
            <x-dialog title="Add dealer" name="dealer-create" :show="old('_modal') === 'dealer-create'">
                <x-slot:trigger>
                    <button type="button" class="btn-primary" @click="open = true">Add dealer</button>
                </x-slot:trigger>
                @include('dealers.partials.fields', [
                    'dealer' => new \App\Models\Dealer(['is_active' => true, 'branch_id' => \App\Support\BranchContext::id()]),
                    'modal' => 'dealer-create',
                    'inDialog' => true,
                ])
            </x-dialog>
        @endif
    </x-page-header>
    <form method="GET" data-live class="mb-4"><input name="q" value="{{ $search }}" placeholder="Name, shop, phone" class="w-full max-w-md rounded-lg border-slate-300 text-sm"></form>
    <x-card class="overflow-x-auto p-0">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-4 py-3">Dealer</th><th class="px-4 py-3">Phones kept</th><th class="px-4 py-3">Value kept</th><th class="px-4 py-3">Paid</th><th class="px-4 py-3">Balance</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
                @forelse ($dealers as $dealer)
                    <tr class="border-t">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $dealer->name }}</p>
                            <p class="text-xs text-slate-500">{{ $dealer->shop_name }} · {{ $dealer->location }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $dealer->phonesKept() }}</td>
                        <td class="px-4 py-3">{{ money($dealer->valueKept()) }}</td>
                        <td class="px-4 py-3">{{ money($dealer->paidTotal()) }}</td>
                        <td class="px-4 py-3">
                            {{ money($dealer->balance()) }}
                            @if ($dealer->isPaidUp())
                                <x-badge tone="green">Paid up</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @if (auth()->user()->hasPermission('dealers.manage'))
                                <button type="button" class="text-emerald-700" @click="$dispatch('dialog-open', 'dealer-{{ $dealer->id }}')">Edit</button>
                                <form method="POST" action="{{ route('dealers.destroy', $dealer) }}" class="inline" data-confirm="Delete {{ $dealer->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-rose-700">Delete</button>
                                </form>
                            @endif
                            <a class="text-emerald-700" href="{{ route('dealers.show', $dealer) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No dealers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $dealers->links() }}</div>
    @if (auth()->user()->hasPermission('dealers.manage'))
        @foreach ($dealers as $dealer)
            <x-dialog title="Edit {{ $dealer->name }}" name="dealer-{{ $dealer->id }}" :show="old('_modal') === 'dealer-'.$dealer->id">
                @include('dealers.partials.fields', [
                    'modal' => 'dealer-'.$dealer->id,
                    'inDialog' => true,
                ])
            </x-dialog>
        @endforeach
    @endif
@endsection
