<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Manufacturing\Models\QualityCheck;

class AmendQualityCheck
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(QualityCheck $qc, User $user): QualityCheck
    {
        return $this->lifecycle->amend($qc, $user);
    }
}
