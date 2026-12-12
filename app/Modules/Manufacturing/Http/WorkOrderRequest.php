<?php

namespace App\Modules\Manufacturing\Http;

use App\Modules\Inventory\Enums\ItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('workOrder');

        return $order ? $this->user()->can('update', $order) : $this->user()->can('work_order.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isCreate = $this->route('workOrder') === null;

        return [
            'item_id' => $isCreate ? ['required', 'integer', Rule::exists('items', 'id')->where('item_type', ItemType::FinishedGood->value)] : ['sometimes'],
            'bom_id' => ['nullable', 'integer', Rule::exists('boms', 'id')],
            'posting_date' => ['required', 'date'],
            'qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'item_id' => 'produk jadi',
            'bom_id' => 'BoM',
            'posting_date' => 'tanggal rencana',
            'qty' => 'kuantitas produksi',
            'notes' => 'catatan',
        ];
    }
}
