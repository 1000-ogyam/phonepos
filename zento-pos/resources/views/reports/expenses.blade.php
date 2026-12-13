@extends('layouts.app')
@section('title', 'Expenses report')
@section('content')
    <x-page-header title="Expenses report" subtitle="Total {{ money($total) }}" />
    @include('reports.partials.range', ['export' => 'expenses'])
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th>Date</th><th>Category</th><th>Note</th><th class="num">Amount</th>
            </tr></thead>
            <tbody>
                @foreach ($expenses as $expense)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $expense->spent_on->format('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $expense->category?->name }}</td>
                        <td class="px-4 py-3">{{ $expense->note }}</td>
                        <td class="num">{{ money($expense->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection
