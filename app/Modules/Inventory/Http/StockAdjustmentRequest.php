<?php

namespace App\Modules\Inventory\Http;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $adjustment = $this->route('stockAdjustment');

        return $adjustment ? $this->user()->can('update', $adjustment) : $this->user()->can('stock_adjustment.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', Rule::exists('items', 'id')],
            'lines.*.warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')],
            'lines.*.batch_id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'lines.*.direction' => ['required', Rule::in(['in', 'out'])],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lines.*.rate' => ['nullable', 'numeric', 'gte:0', 'max:999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal penyesuaian',
            'reason' => 'alasan',
            'lines' => 'baris penyesuaian',
            'lines.*.item_id' => 'item',
            'lines.*.warehouse_id' => 'gudang',
            'lines.*.batch_id' => 'bets',
            'lines.*.direction' => 'arah',
            'lines.*.qty' => 'kuantitas',
            'lines.*.rate' => 'nilai satuan',
        ];
    }
}
