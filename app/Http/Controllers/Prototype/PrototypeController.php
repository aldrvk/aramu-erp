<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Kernel\PermissionMatrix;
use App\Prototype\Screens;
use App\Prototype\Simulation;
use Illuminate\Http\Request;

/** Dasar layar app/Prototype selama modul penggantinya belum ada. Izin dibaca dari user yang login. */
abstract class PrototypeController extends Controller
{
    protected function authorizePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()->can($permission), 403, PermissionMatrix::denial($permission));
    }

    protected function screens(Request $request): Screens
    {
        return Screens::forUser($request->user(), new Simulation);
    }
}
