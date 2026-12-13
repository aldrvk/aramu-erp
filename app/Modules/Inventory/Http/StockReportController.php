<?php

namespace App\Modules\Inventory\Http;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\BuildStockReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockReportController extends Controller
{
    public function __invoke(Request $request, BuildStockReport $report): Response
    {
        $this->requirePermission('stock_report.view');

        return Inertia::render('inventory/Stock', $report->handle($request->integer('item_id') ?: null));
    }
}
