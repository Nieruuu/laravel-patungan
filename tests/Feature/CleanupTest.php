<?php

use App\Models\Bill;
use Illuminate\Support\Facades\Storage;

/*
| Bills nobody uses any more are deleted after 30 days, together with their
| photo, so the app does not keep people's data forever.
*/

it('deletes a bill nobody has changed for 30 days', function () {
    $hostToken = startBill();

    $this->travel(30)->days();
    $this->travel(1)->minute();
    $this->artisan('model:prune')->assertSuccessful();

    $this->get(route('host.show', $hostToken))->assertNotFound();
});

it('keeps a bill the host still changes', function () {
    $hostToken = openBill();

    $this->travel(20)->days();
    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => 'BCA 1234567890'])
        ->assertRedirect();

    $this->travel(20)->days();
    $this->artisan('model:prune')->assertSuccessful();

    $this->get(route('host.show', $hostToken))->assertOk();
});

it('keeps a bill friends still change', function () {
    $hostToken = openBill();

    $this->travel(20)->days();
    joinBill(shareUrl($hostToken), 'Budi');

    $this->travel(20)->days();
    $this->artisan('model:prune')->assertSuccessful();

    $this->get(route('host.show', $hostToken))->assertOk();
});

it('does not count only looking at a bill as using it', function () {
    $hostToken = openBill();

    $this->travel(20)->days();
    $this->get(route('host.show', $hostToken))->assertOk();
    $this->get(shareUrl($hostToken))->assertOk();

    $this->travel(10)->days();
    $this->travel(1)->minute();
    $this->artisan('model:prune')->assertSuccessful();

    $this->get(route('host.show', $hostToken))->assertNotFound();
});

it('deletes the receipt photo along with the bill', function () {
    // The host never finished the bill, so its photo was never deleted.
    Storage::fake();
    readerReturns(null);
    startBillFromPhoto();
    $photo = Bill::sole()->image_path;
    Storage::assertExists($photo);

    $this->travel(31)->days();
    $this->artisan('model:prune')->assertSuccessful();

    expect(Bill::count())->toBe(0);
    Storage::assertMissing($photo);
});

it('cleans up every night at 03:00', function () {
    // The scheduler runs this on its own; on Laravel Cloud it has to be switched on.
    $this->artisan('schedule:list')
        ->expectsOutputToContain('0 3 * * *')
        ->expectsOutputToContain('php artisan model:prune')
        ->assertSuccessful();
});
