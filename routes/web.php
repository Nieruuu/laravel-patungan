<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\HostParticipantController;
use App\Http\Controllers\HostPickController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PaymentInfoController;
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
Route::post('/kelola/{token}/peserta', [HostParticipantController::class, 'store'])->name('host.participants.store');
Route::delete('/kelola/{token}/peserta/{participant}', [HostParticipantController::class, 'destroy'])->whereNumber('participant')->name('host.participants.destroy');
Route::get('/kelola/{token}/peserta/{participant}/pilihan', [HostPickController::class, 'edit'])->whereNumber('participant')->name('host.picks.edit');
Route::put('/kelola/{token}/peserta/{participant}/pilihan', [HostPickController::class, 'update'])->whereNumber('participant')->name('host.picks.update');
Route::put('/kelola/{token}/info-bayar', [PaymentInfoController::class, 'update'])->name('host.payment-info.update');
