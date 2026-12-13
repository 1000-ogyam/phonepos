<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DealerSupplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('dealers.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_unit_id' => ['required', 'exists:product_units,id'],
            'lines.*.agreed_price' => ['required', 'numeric', 'min:0'],
            'lines.*.selected' => ['nullable', 'boolean'],
        ];
    }
}
