<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');

Route::post('/tagihan', [BillController::class, 'store'])->name('bills.store');

// The link the host shares with friends.
Route::get('/p/{slug}', [BillController::class, 'show'])->name('bills.show');

// Host pages. The {token} in the URL is the secret that proves you are the host.
Route::get('/kelola/{token}', [HostController::class, 'show'])->name('host.show');
Route::get('/kelola/{token}/koreksi', [ReceiptController::class, 'edit'])->name('receipt.edit');
Route::put('/kelola/{token}/koreksi', [ReceiptController::class, 'update'])->name('receipt.update');
