@props(['label', 'name', 'type' => 'text', 'value' => null, 'id' => null, 'raw' => false, 'showError' => true])
@php $inputId = $id ?: $name; @endphp
<div>
    <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    @if ($type === 'password')
        <div class="relative mt-1" x-data="{ show: false }">
            <input id="{{ $inputId }}" name="{{ $name }}" :type="show ? 'text' : 'password'" value="{{ $raw ? $value : old($name, $value) }}" {{ $attributes->merge(['class' => 'block w-full rounded-lg border-slate-200 pr-12 text-sm shadow-sm focus:border-navy-700 focus:ring-navy-700']) }}>
            <x-password-eye />
        </div>
    @else
        <input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $raw ? $value : old($name, $value) }}" {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-navy-700 focus:ring-navy-700']) }}>
    @endif
    @if ($showError)
        @error($name)
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    @endif
</div>
