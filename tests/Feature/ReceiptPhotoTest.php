<?php

use App\Models\Bill;
use App\Receipts\ScannedReceipt;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake();

    readerReturns(new ScannedReceipt(
        lines: [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]],
        total: 25_000,
    ));
});

it('shows the receipt photo to the host while they check it', function () {
    $hostToken = startBillFromPhoto();

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.photoUrl', route('receipt.photo.show', $hostToken))
        );

    $this->get(route('receipt.photo.show', $hostToken))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    // The photo is only reachable through the secret host link.
    $this->get(route('receipt.photo.show', 'not-the-host-token'))->assertNotFound();
});

it('has no photo for a receipt typed in by hand', function () {
    $hostToken = startBill();

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.photoUrl', null));

    $this->get(route('receipt.photo.show', $hostToken))->assertNotFound();
});

it('deletes the photo once the bill opens for friends', function () {
    $hostToken = startBillFromPhoto();
    $photo = Bill::sole()->image_path;
    Storage::assertExists($photo);

    $this->put(route('receipt.update', $hostToken), [
        'items' => [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]],
        'service' => 0,
        'tax' => 0,
        'discount' => 0,
        'rounding' => 0,
        'total' => 25_000,
    ]);

    Storage::assertMissing($photo);
    $this->get(route('receipt.photo.show', $hostToken))->assertNotFound();
    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.photoUrl', null));
});
