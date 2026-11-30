<?php

use App\Http\Controllers\Prototype\DemoLoginController;
use App\Http\Controllers\Prototype\DocumentController;
use App\Http\Controllers\Prototype\HomeController;
use App\Http\Controllers\Prototype\PageController;
use App\Http\Middleware\EnsureDemoRole;
use Illuminate\Support\Facades\Route;

Route::get('/login', [DemoLoginController::class, 'create'])->name('login');
Route::post('/login', [DemoLoginController::class, 'store']);
Route::post('/logout', [DemoLoginController::class, 'destroy'])->name('logout');

Route::middleware(EnsureDemoRole::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::whereIn('type', array_keys(config('aramu_permissions.documents')))->group(function () {
        Route::get('/documents/{type}', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/{type}', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{type}/{no}', [DocumentController::class, 'show'])->name('documents.show');
        Route::post('/documents/{type}/{no}/{action}', [DocumentController::class, 'action'])->name('documents.action');
    });

    Route::get('/stock', [PageController::class, 'stock'])->name('stock');
    Route::get('/ledger', [PageController::class, 'ledger'])->name('ledger');
    Route::get('/items', [PageController::class, 'items'])->name('items');
    Route::post('/items', [PageController::class, 'storeItem'])->name('items.store');
    Route::get('/access', [PageController::class, 'access'])->name('access');
});
