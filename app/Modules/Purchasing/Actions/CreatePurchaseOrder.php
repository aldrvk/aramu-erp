<?php

namespace App\Modules\Purchasing\Actions;

use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseOrder;

class CreatePurchaseOrder
{
    public function __construct(private UpdatePurchaseOrder $update) {}

    /** @param array{supplier_id: int|string, posting_date: string, notes?: string|null, lines: list<array{item_id: int|string, qty: string|int, rate: string|int}>} $data */
    public function handle(array $data, User $user): PurchaseOrder
    {
        return $this->update->handle(new PurchaseOrder(['created_by' => $user->id]), $data);
    }
}
