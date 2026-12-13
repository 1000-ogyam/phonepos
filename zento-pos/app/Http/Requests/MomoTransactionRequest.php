<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MomoTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('momo.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:deposit,withdrawal,transfer'],
            'network' => ['required', 'in:mtn,telecel,at'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'fee' => ['required', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'transacted_at' => ['required', 'date'],
        ];
    }
}
