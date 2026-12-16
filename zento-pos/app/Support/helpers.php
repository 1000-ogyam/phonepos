<?php

use App\Services\SettingsRepository;
use Illuminate\Support\Carbon;

function app_origin(?string $url): ?string
{
    $root = rtrim(trim((string) $url), '/');

    if ($root === '') {
        return null;
    }

    if (str_starts_with($root, '//')) {
        return 'https:'.$root;
    }

    if (! preg_match('#^https?://#i', $root)) {
        return 'https://'.$root;
    }

    return $root;
}

function setting(string $key, mixed $default = null): mixed
{
    return app(SettingsRepository::class)->get($key, $default);
}

function business_logo_file(): ?string
{
    $path = setting('business_logo');

    if (! is_string($path) || $path === '' || str_contains($path, '..') || ! str_starts_with($path, 'brand/')) {
        return null;
    }

    $full = storage_path('app/public/'.$path);

    return is_file($full) ? $full : null;
}

function business_logo_url(): ?string
{
    $full = business_logo_file();

    if ($full === null) {
        return null;
    }

    return route('brand.logo').'?v='.filemtime($full);
}

function money(mixed $amount): string
{
    $symbol = setting('currency_symbol', 'GH₵');

    return $symbol.' '.number_format((float) $amount, 2);
}

function payment_methods(): array
{
    $methods = setting('payment_methods', ['cash', 'momo', 'card']);

    return is_array($methods) && $methods !== [] ? array_values($methods) : ['cash', 'momo', 'card'];
}

function tax_rate(): float
{
    $enabled = setting('tax_enabled', '0');
    $on = $enabled === '1' || $enabled === 1 || $enabled === true;

    return $on ? (float) setting('tax_rate', 0) : 0.0;
}

function normalize_imei(string $imei): string
{
    return preg_replace('/\D+/', '', $imei) ?? '';
}

function local_dt(mixed $value, string $format = 'd M Y, H:i'): string
{
    if (! $value) {
        return '—';
    }

    return Carbon::parse($value)->timezone(config('app.timezone'))->format($format);
}

function status_tone(string $status): string
{
    return match ($status) {
        'in_stock', 'received', 'completed', 'active', 'paid_up' => 'green',
        'pending', 'in_transit', 'low_stock' => 'amber',
        'sold' => 'blue',
        'with_dealer', 'transferred' => 'indigo',
        'returned', 'returned_supplier', 'inactive' => 'slate',
        default => 'slate',
    };
}

function status_label(string $status): string
{
    return match ($status) {
        'in_stock' => 'In stock',
        'with_dealer' => 'With dealer',
        'returned_supplier' => 'Returned to supplier',
        'in_transit' => 'In transit',
        'paid_up' => 'Paid up',
        'low_stock' => 'Low stock',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}
