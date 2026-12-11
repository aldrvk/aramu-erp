<?php

namespace App\Http\Controllers;

use App\Kernel\PermissionMatrix;

abstract class Controller
{
    /**
     * Untuk halaman tanpa model (daftar, form baru, laporan). Aksi pada dokumen memakai DocumentPolicy.
     */
    protected function requirePermission(string $permission): void
    {
        PermissionMatrix::inspect(request()->user(), $permission)->authorize();
    }
}
