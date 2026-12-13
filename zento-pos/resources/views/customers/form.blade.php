@extends('layouts.app')
@section('title', $customer->exists ? 'Edit customer' : 'New customer')
@section('content')
    <x-page-header :title="$customer->exists ? 'Edit customer' : 'New customer'" />
    @if (!empty($needsBranch) && $needsBranch)
        <x-card><p class="text-sm">Select a branch in the top bar first.</p></x-card>
    @else
        <x-card class="max-w-xl">
            @include('customers.partials.fields', [
                'modal' => $customer->exists ? 'customer-'.$customer->id : 'customer-create',
                'inDialog' => false,
            ])
        </x-card>
    @endif
@endsection
