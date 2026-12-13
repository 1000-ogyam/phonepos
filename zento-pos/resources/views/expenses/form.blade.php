@extends('layouts.app')
@section('title', $expense->exists ? 'Edit expense' : 'New expense')
@section('content')
    <x-page-header :title="$expense->exists ? 'Edit expense' : 'Record expense'" />
    @if (!empty($needsBranch) && $needsBranch)
        <x-card><p class="text-sm">Select a branch in the top bar first.</p></x-card>
    @else
        <x-card class="max-w-xl">
            @include('expenses.partials.fields', [
                'modal' => $expense->exists ? 'expense-'.$expense->id : 'expense-create',
                'inDialog' => false,
            ])
        </x-card>
    @endif
@endsection
