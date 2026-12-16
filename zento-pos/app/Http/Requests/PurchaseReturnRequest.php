<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('suppliers.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'returned_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['nullable', 'array'],
            'lines.*.quantity' => ['nullable', 'integer', 'min:0'],
            'lines.*.units' => ['nullable', 'array'],
            'lines.*.units.*' => ['integer'],
        ];
    }
}
