@props(['tone' => 'slate'])
@php
$tones = [
    'green' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
    'red' => 'bg-rose-50 text-rose-800 ring-rose-600/20',
    'amber' => 'bg-amber-50 text-amber-900 ring-amber-600/20',
    'blue' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
    'indigo' => 'bg-indigo-50 text-indigo-800 ring-indigo-600/20',
    'slate' => 'bg-slate-100 text-slate-700 ring-slate-500/15',
    'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
    'warning' => 'bg-amber-50 text-amber-900 ring-amber-600/20',
    'danger' => 'bg-rose-50 text-rose-800 ring-rose-600/20',
    'info' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($tones[$tone] ?? $tones['slate'])]) }}>{{ $slot }}</span>
