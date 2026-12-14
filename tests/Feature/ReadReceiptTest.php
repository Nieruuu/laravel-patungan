<?php

use App\Jobs\ReadReceipt;
use App\Models\Bill;
use App\Receipts\ScannedReceipt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake());

it('reads the photo and hands the receipt to the host to check', function () {
    readerReturns(new ScannedReceipt(
        lines: [
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            ['name' => 'Es teh', 'quantity' => 2, 'price' => 10_000],
        ],
        service: 5_000,
        tax: 10_000,
        total: 55_000,
    ));

    $hostToken = startBillFromPhoto();

    // The queue runs straight away in tests, so the reading is already done.
    $this->get(route('receipt.reading.show', $hostToken))
        ->assertRedirect(route('receipt.edit', $hostToken));

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'review')
            ->where('bill.readFailed', false)
            // "Es teh x2, 10.000" becomes one item per glass.
            ->has('bill.items', 3)
            ->where('bill.items.0.name', 'Nasi goreng')
            ->where('bill.items.0.price', 30_000)
            ->where('bill.items.1.name', 'Es teh')
            ->where('bill.items.1.price', 5_000)
            ->where('bill.items.2.price', 5_000)
            ->where('bill.service', 5_000)
            ->where('bill.tax', 10_000)
            ->where('bill.total', 55_000)
        );
});

it('keeps the host on the waiting page while the photo is read', function () {
    // Nothing runs the queue, so the photo stays "being read".
    Queue::fake();

    $hostToken = startBillFromPhoto();

    $this->get(route('receipt.reading.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->component('receipt/reading')
            ->where('bill.title', 'Makan Malam')
            ->where('photoUrl', route('receipt.photo.show', $hostToken))
        );

    $this->get(route('host.show', $hostToken))
        ->assertRedirect(route('receipt.reading.show', $hostToken));
    $this->get(route('receipt.edit', $hostToken))
        ->assertRedirect(route('receipt.reading.show', $hostToken));
});

it('asks the host to type the receipt in when the photo cannot be read', function () {
    readerReturns(null);

    $hostToken = startBillFromPhoto();

    $this->get(route('receipt.reading.show', $hostToken))
        ->assertRedirect(route('receipt.edit', $hostToken));

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'review')
            ->where('bill.readFailed', true)
            ->where('bill.items', [])
        );
});

it('treats a photo with no items on it as unreadable', function () {
    // For example a photo of the table instead of the receipt.
    readerReturns(new ScannedReceipt(lines: [], total: 50_000));

    $hostToken = startBillFromPhoto();

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.readFailed', true)
            ->where('bill.items', [])
            ->where('bill.total', 0)
        );
});

it('lets the host stop waiting and type the receipt in', function () {
    Queue::fake();
    $hostToken = startBillFromPhoto();

    $this->delete(route('receipt.reading.destroy', $hostToken))
        ->assertRedirect(route('receipt.edit', $hostToken));

    // The AI finishes after the host gave up on it.
    readerReturns(new ScannedReceipt(
        lines: [['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000]],
        total: 30_000,
    ));
    ReadReceipt::dispatchSync(Bill::sole());

    // Its result is thrown away, so it cannot overwrite what the host types.
    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'review')
            ->where('bill.readFailed', false)
            ->where('bill.items', [])
        );
});

it('asks the host to type the receipt in when reading crashes or takes too long', function () {
    Queue::fake();
    $hostToken = startBillFromPhoto();

    // What the queue worker does when the job throws or runs out of time.
    (new ReadReceipt(Bill::sole()))->failed(new RuntimeException('Timed out.'));

    $this->get(route('receipt.edit', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'review')
            ->where('bill.readFailed', true)
        );
});

it('writes down why a photo could not be read', function () {
    // So a wrong API key or a used-up quota can be found in the log.
    Log::spy();
    readerReturns(null);

    startBillFromPhoto();

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context) => $context['reason'] === 'The fake reader was told to fail.')
        ->once();
});
