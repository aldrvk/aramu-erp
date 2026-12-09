<?php

namespace App\Modules\Accounting\Http;

use App\Http\Controllers\Controller;
use App\Kernel\PermissionMatrix;
use App\Modules\Accounting\Actions\BuildLedgerReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LedgerReportController extends Controller
{
    public function __invoke(Request $request, BuildLedgerReport $report): Response
    {
        abort_unless($request->user()->can('ledger_report.view'), 403, PermissionMatrix::denial('ledger_report.view'));

        return Inertia::render('accounting/Ledger', $report->handle());
    }
}
