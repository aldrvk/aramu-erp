<?php

namespace App\Modules\Purchasing\Http;

use App\Modules\Purchasing\Models\SupplierPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('supplierPayment'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->whereIn('code', SupplierPayment::PAYMENT_ACCOUNTS)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal bayar',
            'account_id' => 'dibayar dari',
            'amount' => 'nilai pembayaran',
            'reference' => 'nomor referensi',
            'notes' => 'catatan',
        ];
    }
}
