<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Purchasing\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

class UpdateSupplierPayment
{
    public function __construct(private GuardSupplierPaymentAmount $guard) {}

    /** @param array{posting_date: string, account_id: int|string, amount: string|int, reference?: string|null, notes?: string|null} $data */
    public function handle(SupplierPayment $payment, array $data): SupplierPayment
    {
        if (! $payment->status->isEditable()) {
            throw new InvalidDocumentAction("{$payment->number} sudah {$payment->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($payment, $data) {
            $payment->fill([
                'posting_date' => $data['posting_date'],
                'account_id' => (int) $data['account_id'],
                'amount' => bcadd((string) $data['amount'], '0', 2),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->guard->handle($payment);

            return $payment;
        });
    }
}
