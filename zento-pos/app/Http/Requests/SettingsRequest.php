<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:250'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'receipt_footer' => ['nullable', 'string', 'max:250'],
            'currency_code' => ['required', 'string', 'max:8'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'receipt_paper' => ['required', 'in:80mm,a4'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['in:cash,momo,card'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'sms_admin_phone' => ['nullable', 'string', 'max:20'],
            'sms_sender' => ['nullable', 'string', 'max:11'],
            'sms_api_key' => ['nullable', 'string', 'max:120'],
        ];
    }
}
