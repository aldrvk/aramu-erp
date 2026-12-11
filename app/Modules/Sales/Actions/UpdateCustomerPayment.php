<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Sales\Models\CustomerPayment;
use Illuminate\Support\Facades\DB;

class UpdateCustomerPayment
{
    public function __construct(private GuardCustomerPaymentAmount $guard) {}

    /** @param array{posting_date: string, account_id: int|string, amount: string|int, reference?: string|null, notes?: string|null} $data */
    public function handle(CustomerPayment $payment, array $data): CustomerPayment
    {
        if (! $payment->status->isEditable()) {
            throw new InvalidDocumentAction("{$payment->number} sudah {$payment->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($payment, $data) {
            $payment->update([
                'posting_date' => $data['posting_date'],
                'account_id' => $data['account_id'],
                'amount' => bcadd((string) $data['amount'], '0', 2),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $this->guard->handle($payment);

            return $payment;
        });
    }
}
