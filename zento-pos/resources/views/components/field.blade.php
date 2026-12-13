@props(['label', 'name', 'type' => 'text', 'value' => null, 'id' => null, 'raw' => false, 'showError' => true])
@php $inputId = $id ?: $name; @endphp
<div>
    <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $raw ? $value : old($name, $value) }}" {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500']) }}>
    @if ($showError)
        @error($name)
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    @endif
</div>
