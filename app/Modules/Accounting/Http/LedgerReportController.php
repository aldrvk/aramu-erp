<?php

namespace App\Modules\Accounting\Http;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\BuildLedgerReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LedgerReportController extends Controller
{
    public function __invoke(Request $request, BuildLedgerReport $report): Response
    {
        $this->requirePermission('ledger_report.view');

        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;
        $accountId = $request->integer('account_id') ?: null;

        return Inertia::render('accounting/Ledger', $report->handle($from, $to, $accountId));
    }
}
