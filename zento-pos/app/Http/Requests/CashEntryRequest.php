<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cash.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', 'in:cash,momo'],
            'type' => ['required', 'in:opening,deposit,withdrawal,closing'],
            'amount' => ['required', 'numeric', 'min:0'],
            'entry_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }
}
