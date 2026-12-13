<?php

namespace App\Modules\Manufacturing\Http;

use Illuminate\Foundation\Http\FormRequest;

class ProductionEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('productionEntry'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'batch_code' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal produksi',
            'batch_code' => 'kode bets',
            'notes' => 'catatan',
        ];
    }
}
