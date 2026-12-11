<?php

namespace App\Modules\Sales\Http;

use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SalesInvoiceRequest extends FormRequest
{
    public function authorize(): Response
    {
        $invoice = $this->route('salesInvoice');

        return $invoice instanceof SalesInvoice ? Gate::inspect('update', $invoice) : abort(404);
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
        return ['posting_date' => 'tanggal faktur'];
    }
}
