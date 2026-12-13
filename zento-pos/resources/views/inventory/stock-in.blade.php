@extends('layouts.app')
@section('title', 'Stock in')
@section('content')
    <x-page-header title="Stock in" subtitle="Phones need one IMEI per unit. Accessories need a quantity." />
    <x-card>
        @include('inventory.partials.stock-in')
    </x-card>
@endsection
