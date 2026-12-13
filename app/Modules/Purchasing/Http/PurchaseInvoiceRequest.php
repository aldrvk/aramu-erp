<?php

namespace App\Modules\Purchasing\Http;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('purchaseInvoice'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal tagihan',
            'notes' => 'catatan',
        ];
    }
}
