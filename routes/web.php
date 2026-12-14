<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\HostParticipantController;
use App\Http\Controllers\HostPickController;
use App\Http\Controllers\LockController;
use App\Http\Controllers\PaidController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PaymentInfoController;
use App\Http\Controllers\PickController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceiptPhotoController;
use App\Http\Middleware\EnsureBillIsOpen;
use App\Http\Middleware\RecordBillActivity;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');

Route::post('/tagihan', [BillController::class, 'store'])->name('bills.store');

// Reading a photo uses the AI quota, so uploads are limited (see AppServiceProvider).
Route::post('/tagihan/foto', [ReceiptPhotoController::class, 'store'])
    ->middleware('throttle:receipt-photos')
    ->name('receipt.photo.store');

/*
| Every request below is about one bill. Changing it (anything but a GET)
| keeps it from being deleted after 30 days; see RecordBillActivity.
*/
Route::middleware(RecordBillActivity::class)->group(function () {
    /*
    | The link the host shares with friends. {bill:slug} finds the bill by its slug.
    */
    Route::get('/p/{bill:slug}', [BillController::class, 'show'])->name('bills.show');

    Route::middleware(EnsureBillIsOpen::class)->group(function () {
        Route::post('/p/{bill:slug}/gabung', [ParticipantController::class, 'store'])->name('participants.store');
        Route::put('/p/{bill:slug}/pilihan', [PickController::class, 'update'])->name('picks.update');
    });

    /*
    | Host pages. The {token} in the URL is the secret that proves you are the host.
    */
    Route::get('/kelola/{token}', [HostController::class, 'show'])->name('host.show');
    Route::get('/kelola/{token}/membaca', [ReadingController::class, 'show'])->name('receipt.reading.show');
    Route::delete('/kelola/{token}/membaca', [ReadingController::class, 'destroy'])->name('receipt.reading.destroy');
    Route::get('/kelola/{token}/foto', [ReceiptPhotoController::class, 'show'])->name('receipt.photo.show');
    Route::put('/kelola/{token}/info-bayar', [PaymentInfoController::class, 'update'])->name('host.payment-info.update');
    Route::post('/kelola/{token}/kunci', [LockController::class, 'store'])->name('host.lock.store');
    Route::delete('/kelola/{token}/kunci', [LockController::class, 'destroy'])->name('host.lock.destroy');
    Route::put('/kelola/{token}/peserta/{participant}/lunas', [PaidController::class, 'update'])->whereNumber('participant')->name('host.paid.update');

    // Changing the receipt or the people on it is only possible while the bill is open.
    Route::middleware(EnsureBillIsOpen::class)->group(function () {
        Route::get('/kelola/{token}/koreksi', [ReceiptController::class, 'edit'])->name('receipt.edit');
        Route::put('/kelola/{token}/koreksi', [ReceiptController::class, 'update'])->name('receipt.update');

        Route::post('/kelola/{token}/peserta', [HostParticipantController::class, 'store'])->name('host.participants.store');
        Route::delete('/kelola/{token}/peserta/{participant}', [HostParticipantController::class, 'destroy'])->whereNumber('participant')->name('host.participants.destroy');

        Route::get('/kelola/{token}/peserta/{participant}/pilihan', [HostPickController::class, 'edit'])->whereNumber('participant')->name('host.picks.edit');
        Route::put('/kelola/{token}/peserta/{participant}/pilihan', [HostPickController::class, 'update'])->whereNumber('participant')->name('host.picks.update');
    });
});
