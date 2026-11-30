<?php

namespace App\Http\Controllers\Prototype;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends PrototypeController
{
    public function stock(Request $request): Response
    {
        $this->authorizePermission($request, 'stock_report.view');

        return Inertia::render('inventory/Stock', $this->screens($request)->stock());
    }

    public function ledger(Request $request): Response
    {
        $this->authorizePermission($request, 'ledger_report.view');

        return Inertia::render('accounting/Ledger', $this->screens($request)->ledger());
    }

    public function items(Request $request): Response
    {
        $this->authorizePermission($request, 'master_data.view');

        return Inertia::render('master/Items', $this->screens($request)->items());
    }

    public function access(Request $request): Response
    {
        $this->authorizePermission($request, 'users.view');

        return Inertia::render('system/Access', $this->screens($request)->access());
    }
}
