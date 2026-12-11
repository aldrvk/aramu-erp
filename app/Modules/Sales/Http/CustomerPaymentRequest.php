<?php

namespace App\Modules\Sales\Http;

use App\Modules\Sales\Models\CustomerPayment;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Ubah draf Penerimaan Kas. Batas sisa tagihan diperiksa di Action, di dalam transaksi yang mengunci Faktur.
 */
class CustomerPaymentRequest extends FormRequest
{
    public function authorize(): Response
    {
        $payment = $this->route('customerPayment');

        return $payment instanceof CustomerPayment ? Gate::inspect('update', $payment) : abort(404);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'account_id' => ['required', Rule::exists('accounts', 'id')->whereIn('code', CustomerPayment::RECEIPT_ACCOUNTS)],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['posting_date' => 'tanggal terima', 'account_id' => 'akun penerimaan', 'amount' => 'nilai', 'reference' => 'nomor referensi'];
    }
}
