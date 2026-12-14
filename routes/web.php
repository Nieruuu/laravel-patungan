<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PickController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');

Route::post('/tagihan', [BillController::class, 'store'])->name('bills.store');

// The link the host shares with friends. {bill:slug} finds the bill by its slug.
Route::get('/p/{bill:slug}', [BillController::class, 'show'])->name('bills.show');
Route::post('/p/{bill:slug}/gabung', [ParticipantController::class, 'store'])->name('participants.store');
Route::put('/p/{bill:slug}/pilihan', [PickController::class, 'update'])->name('picks.update');

// Host pages. The {token} in the URL is the secret that proves you are the host.
Route::get('/kelola/{token}', [HostController::class, 'show'])->name('host.show');
Route::get('/kelola/{token}/koreksi', [ReceiptController::class, 'edit'])->name('receipt.edit');
Route::put('/kelola/{token}/koreksi', [ReceiptController::class, 'update'])->name('receipt.update');
