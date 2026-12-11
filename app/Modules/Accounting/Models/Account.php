<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Accounting\Enums\AccountType;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property AccountType $account_type
 * @property bool $is_active
 */
class Account extends Model
{
    protected $fillable = ['code', 'name', 'account_type', 'is_active'];

    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'is_active' => 'boolean',
        ];
    }
}
