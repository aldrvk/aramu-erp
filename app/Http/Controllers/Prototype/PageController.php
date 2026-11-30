<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Prototype\DemoSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function stock(DemoSession $demo): Response
    {
        $demo->authorize('stock_report.view');

        return Inertia::render('inventory/Stock', $demo->screens()->stock());
    }

    public function ledger(DemoSession $demo): Response
    {
        $demo->authorize('ledger_report.view');

        return Inertia::render('accounting/Ledger', $demo->screens()->ledger());
    }

    public function items(DemoSession $demo): Response
    {
        $demo->authorize('master_data.view');

        return Inertia::render('master/Items', $demo->screens()->items());
    }

    public function storeItem(DemoSession $demo): RedirectResponse
    {
        $demo->authorize('master_data.manage');

        return Inertia::flash('notice', 'Form item baru (kode, nama, lini, satuan, masa simpan, konversi satuan) dibangun bersama master data di M1.')->back();
    }

    public function access(DemoSession $demo): Response
    {
        $demo->authorize('users.view');

        return Inertia::render('system/Access', $demo->screens()->access());
    }
}
