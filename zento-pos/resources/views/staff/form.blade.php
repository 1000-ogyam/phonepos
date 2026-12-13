@extends('layouts.app')
@section('title', $member->exists ? 'Edit staff' : 'New staff')
@section('content')
    <x-page-header :title="$member->exists ? 'Edit staff' : 'New staff'" />
    <x-card class="max-w-xl">
        @include('staff.partials.fields', [
            'modal' => $member->exists ? 'staff-'.$member->id : 'staff-create',
            'inDialog' => false,
        ])
    </x-card>
@endsection
