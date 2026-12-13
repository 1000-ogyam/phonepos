@extends('layouts.app')
@section('title', 'Adjust stock')
@section('content')
    <x-page-header title="Adjust quantity" subtitle="Use this for accessories. Phones are adjusted from the IMEI list." />
    <x-card class="max-w-xl">
        @include('inventory.partials.adjust')
    </x-card>
@endsection
