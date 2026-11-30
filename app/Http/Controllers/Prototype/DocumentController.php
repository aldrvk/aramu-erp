<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Prototype\DemoSession;
use App\Prototype\Simulation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman dokumen generik untuk ke-13 jenis dokumen di config/aramu_permissions.php.
 * Aksi belum mengubah data: server memeriksa izin dan status, lalu menjelaskan apa yang akan terjadi.
 * Setelah Kernel (M2) ada, setiap aksi memanggil Action seperti SubmitSalesOrder.
 */
class DocumentController extends Controller
{
    public function index(string $type, DemoSession $demo): Response
    {
        $demo->authorize("{$type}.view");

        return Inertia::render('documents/Index', $demo->screens()->documentList($type));
    }

    public function show(string $type, string $no, DemoSession $demo, Simulation $sim): Response
    {
        $demo->authorize("{$type}.view");

        return Inertia::render('documents/Show', $demo->screens()->documentShow($sim->find($type, $no)));
    }

    public function store(string $type, DemoSession $demo): RedirectResponse
    {
        abort_if(config("aramu_permissions.documents.{$type}.source") !== null, 404);
        $demo->authorize("{$type}.create");

        return Inertia::flash('notice', 'Form '.config("aramu_permissions.documents.{$type}.label").' baru dibangun bersama modulnya (M3 sampai M5). Nomor akan diambil dari penomoran seri otomatis.')->back();
    }

    public function action(string $type, string $no, string $action, DemoSession $demo, Simulation $sim): RedirectResponse
    {
        $demo->authorize("{$type}.view");
        $doc = $sim->find($type, $no);
        $screens = $demo->screens();

        $allowed = collect($screens->actions($doc))->firstWhere('key', $action)
            ?? abort(409, "Aksi ini tidak berlaku untuk {$no} yang berstatus {$doc['status']}.");
        $demo->authorize($allowed['permission']);

        return Inertia::flash('notice', 'Simulasi: '.$screens->notice($doc, $action).' Aksi ini aktif setelah Kernel dokumen (M2) dibangun.')->back();
    }
}
