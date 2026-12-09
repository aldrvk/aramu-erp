<?php

use App\Http\Controllers\Prototype\DocumentController;
use App\Http\Controllers\Prototype\HomeController;
use App\Http\Controllers\Prototype\PageController;
use App\Modules\Accounting\Http\LedgerReportController;
use App\Modules\Inventory\Http\StockReportController;
use Illuminate\Support\Facades\Route;

// Masuk, keluar, ubah profil, dan ganti sandi didaftarkan Fortify (config/fortify.php).

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::inertia('/profil', 'account/Profile')->name('profile');

    Route::whereIn('type', array_keys(config('aramu_permissions.documents')))->group(function () {
        Route::get('/documents/{type}', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/{type}', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{type}/{no}', [DocumentController::class, 'show'])->name('documents.show');
        Route::post('/documents/{type}/{no}/{action}', [DocumentController::class, 'action'])->name('documents.action');
    });

    Route::get('/stock', StockReportController::class)->name('stock');
    Route::get('/ledger', LedgerReportController::class)->name('ledger');
    Route::get('/items', [PageController::class, 'items'])->name('items');
    Route::get('/access', [PageController::class, 'access'])->name('access');
});
