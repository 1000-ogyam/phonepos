@extends('layouts.app')
@section('title', 'Trash')
@section('content')
    <x-page-header title="Trash" subtitle="Deleted products stay here until you restore them.">
        <a href="{{ route('products.index') }}" class="btn-secondary">Products</a>
    </x-page-header>
    <x-card class="overflow-x-auto p-0">
        <table class="shop-table">
            <thead><tr>
                <th>Product</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="actions">Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="name">{{ $product->name }}</td>
                        <td class="sku">{{ $product->sku }}</td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td class="actions">
                            <form method="POST" action="{{ route('products.restore', $product->id) }}">
                                @csrf
                                <button class="text-navy-800">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Trash is empty.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
    <div class="mt-3">{{ $products->links() }}</div>
@endsection
