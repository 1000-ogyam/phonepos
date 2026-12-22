@props(['disabled' => false])
@php $password = $attributes->get('type') === 'password'; @endphp
@if ($password)
    <div class="relative" x-data="{ show: false }">
        <input @disabled($disabled) :type="show ? 'text' : 'password'" {{ $attributes->except('type')->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm pr-12']) }}>
        <x-password-eye />
    </div>
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) }}>
@endif
