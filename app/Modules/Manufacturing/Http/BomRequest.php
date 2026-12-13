<?php

namespace App\Modules\Manufacturing\Http;

use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Manufacturing\Models\Bom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bom = $this->route('bom');

        return $bom ? $this->user()->can('update', $bom) : $this->user()->can('bom.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('item_type', ItemType::FinishedGood->value)],
            'output_qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'posting_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'distinct', Rule::exists('items', 'id')->whereIn('item_type', Bom::COMPONENT_TYPES)],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'item_id' => 'produk jadi',
            'output_qty' => 'hasil per batch',
            'posting_date' => 'tanggal posting',
            'notes' => 'catatan',
            'lines' => 'komponen bahan',
            'lines.*.item_id' => 'bahan',
            'lines.*.qty' => 'kuantitas',
        ];
    }
}
