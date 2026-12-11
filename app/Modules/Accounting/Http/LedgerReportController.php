<?php

namespace App\Modules\Accounting\Http;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\BuildLedgerReport;
use Inertia\Inertia;
use Inertia\Response;

class LedgerReportController extends Controller
{
    public function __invoke(BuildLedgerReport $report): Response
    {
        $this->requirePermission('ledger_report.view');

        return Inertia::render('accounting/Ledger', $report->handle());
    }
}
