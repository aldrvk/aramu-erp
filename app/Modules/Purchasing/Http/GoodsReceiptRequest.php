<?php

namespace App\Modules\Purchasing\Http;

use App\Modules\Purchasing\Models\GoodsReceipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('goodsReceipt'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var GoodsReceipt $receipt */
        $receipt = $this->route('goodsReceipt');

        return [
            'posting_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer', 'distinct', Rule::exists('goods_receipt_items', 'id')->where('goods_receipt_id', $receipt->id)],
            'lines.*.batch_code' => ['required', 'string', 'max:60'],
            'lines.*.expiry_date' => ['nullable', 'date'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal terima',
            'notes' => 'catatan',
            'lines' => 'daftar barang',
            'lines.*.batch_code' => 'kode bets',
            'lines.*.expiry_date' => 'tanggal kedaluwarsa',
            'lines.*.qty' => 'kuantitas',
        ];
    }
}
