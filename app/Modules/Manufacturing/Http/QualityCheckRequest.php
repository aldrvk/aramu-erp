<?php

namespace App\Modules\Manufacturing\Http;

use App\Modules\Manufacturing\Models\QualityCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QualityCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('qualityCheck'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'result' => ['required', Rule::in([QualityCheck::PASSED, QualityCheck::FAILED])],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'posting_date' => 'tanggal pemeriksaan',
            'result' => 'hasil QC',
            'notes' => 'catatan',
        ];
    }
}
