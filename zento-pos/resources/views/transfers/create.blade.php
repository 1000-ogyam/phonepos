@extends('layouts.app')
@section('title', 'New transfer')
@section('content')
    <x-page-header title="New transfer" subtitle="Pick the source branch that currently holds the stock." />
    <x-card>
        @include('transfers.partials.fields')
    </x-card>
@endsection
