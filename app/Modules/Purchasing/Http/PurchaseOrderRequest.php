<?php

namespace App\Modules\Purchasing\Http;

use App\Kernel\PermissionMatrix;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validasi buat dan ubah draf. Otorisasi diperiksa lebih dulu lewat DocumentPolicy,
 * supaya peran tanpa izin mendapat penolakan, bukan pesan validasi.
 */
class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): Response
    {
        $order = $this->route('purchaseOrder');

        return $order instanceof PurchaseOrder
            ? Gate::inspect('update', $order)
            : PermissionMatrix::inspect($this->user(), 'purchase_order.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'posting_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'distinct', Rule::exists('items', 'id')->whereIn('item_type', PurchaseOrder::PURCHASABLE)->where('is_active', true)],
            'lines.*.qty' => ['required', 'decimal:0,4', 'gt:0', 'max:99999999'],
            'lines.*.rate' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'pemasok',
            'posting_date' => 'tanggal',
            'lines' => 'baris barang',
            'lines.*.item_id' => 'barang',
            'lines.*.qty' => 'qty',
            'lines.*.rate' => 'harga beli',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lines.required' => 'Tambahkan minimal satu baris barang.',
            'lines.*.item_id.exists' => 'Pilih bahan baku atau kemasan yang masih aktif.',
            'lines.*.item_id.distinct' => 'Barang yang sama cukup ditulis di satu baris.',
        ];
    }
}
