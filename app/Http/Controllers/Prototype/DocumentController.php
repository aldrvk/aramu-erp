<?php

namespace App\Http\Controllers\Prototype;

use App\Kernel\Enums\DocStatus;
use App\Prototype\Simulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman dokumen generik untuk ke-13 jenis dokumen di config/aramu_permissions.php.
 * Aksi belum mengubah data: server memeriksa izin dan status, lalu menjelaskan apa yang akan terjadi.
 * Setiap jenis dipindah ke modulnya (P2 sampai P4), dengan aksi yang memanggil Action seperti SubmitSalesOrder.
 */
class DocumentController extends PrototypeController
{
    public function index(Request $request, string $type): Response
    {
        $this->authorizePermission($request, "{$type}.view");

        return Inertia::render('documents/Index', $this->screens($request)->documentList($type));
    }

    public function show(Request $request, string $type, string $no, Simulation $sim): Response
    {
        $this->authorizePermission($request, "{$type}.view");

        return Inertia::render('documents/Show', $this->screens($request)->documentShow($sim->find($type, $no)));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        abort_if(config("aramu_permissions.documents.{$type}.source") !== null, 404);
        $this->authorizePermission($request, "{$type}.create");

        return $this->notice('Form '.config("aramu_permissions.documents.{$type}.label").' baru belum tersedia.');
    }

    public function action(Request $request, string $type, string $no, string $action, Simulation $sim): RedirectResponse
    {
        $this->authorizePermission($request, "{$type}.view");
        $doc = $sim->find($type, $no);
        $screens = $this->screens($request);

        $allowed = collect($screens->actions($doc))->firstWhere('key', $action)
            ?? abort(409, "Aksi ini tidak berlaku untuk {$no} yang berstatus ".DocStatus::from($doc['status'])->label().'.');
        $this->authorizePermission($request, $allowed['permission']);

        return $this->notice($screens->notice($doc, $action).' Perubahan ini belum disimpan.');
    }

    private function notice(string $message): RedirectResponse
    {
        return Inertia::flash('toast', ['kind' => 'info', 'message' => $message])->back();
    }
}
