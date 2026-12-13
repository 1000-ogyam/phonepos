@extends('layouts.app')
@section('title', $product->exists ? 'Edit product' : 'New product')
@section('content')
    <x-page-header :title="$product->exists ? 'Edit product' : 'New product'" subtitle="Catalog is shared. Stock stays with each branch." />
    <x-card class="max-w-3xl">
        @include('products.partials.fields', [
            'modal' => $product->exists ? 'product-'.$product->id : 'product-create',
            'inDialog' => false,
        ])
    </x-card>
@endsection
