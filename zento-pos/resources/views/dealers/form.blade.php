@extends('layouts.app')
@section('title', $dealer->exists ? 'Edit dealer' : 'New dealer')
@section('content')
    <x-page-header :title="$dealer->exists ? 'Edit dealer' : 'New dealer'" />
    <x-card class="max-w-xl">
        @include('dealers.partials.fields', [
            'modal' => $dealer->exists ? 'dealer-'.$dealer->id : 'dealer-create',
            'inDialog' => false,
        ])
    </x-card>
@endsection
