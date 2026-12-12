<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Manufacturing\Models\Bom;

class CancelBom
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(Bom $bom, User $user): Bom
    {
        return $this->lifecycle->cancel($bom, $user);
    }
}
