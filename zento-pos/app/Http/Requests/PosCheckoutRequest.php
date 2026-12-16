<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PosCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('pos.access') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = json_decode((string) $this->input('items_json', '[]'), true);

        $this->merge([
            'items' => is_array($items) ? $items : [],
        ]);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_unit_id' => ['nullable', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'client_ref' => ['nullable', 'string', 'max:64'],
            'sold_at' => ['nullable', 'date'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'order_discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,momo,card,split'],
            'tendered' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payments' => ['required_if:payment_method,split', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,momo,card'],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
