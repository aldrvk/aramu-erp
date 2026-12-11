<?php

namespace App\Modules\Sales\Actions;

use App\Models\User;
use App\Modules\Sales\Models\SalesOrder;

class CreateSalesOrder
{
    public function __construct(private UpdateSalesOrder $update) {}

    /** @param array{customer_id: int|string, posting_date: string, notes?: string|null, lines: list<array{item_id: int|string, qty: string|int, rate: string|int}>} $data */
    public function handle(array $data, User $user): SalesOrder
    {
        return $this->update->handle(new SalesOrder(['created_by' => $user->id]), $data);
    }
}
