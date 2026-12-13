<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DealerPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('dealers.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,momo,card'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }
}
