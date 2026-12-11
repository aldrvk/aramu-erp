<?php

namespace App\Modules\Sales\Http;

use App\Modules\Sales\Models\DeliveryNote;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Ubah draf Surat Jalan. Sisa qty terhadap Sales Order diperiksa di Action, di dalam transaksi yang mengunci SO.
 */
class DeliveryNoteRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->note());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'posting_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'distinct', Rule::exists('delivery_note_items', 'id')->where('delivery_note_id', $this->note()->id)],
            'lines.*.qty' => ['required', 'decimal:0,4', 'gt:0', 'max:99999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['posting_date' => 'tanggal', 'lines' => 'baris barang', 'lines.*.qty' => 'qty'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['lines.required' => 'Sisakan minimal satu baris barang yang dikirim.'];
    }

    private function note(): DeliveryNote
    {
        $note = $this->route('deliveryNote');

        return $note instanceof DeliveryNote ? $note : abort(404);
    }
}
