<?php

use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Everything someone could try to change on a locked bill.
 *
 * @param  array<string, string>  $budiPhone
 */
function tryToChange(string $change, string $hostToken, string $shareUrl, array $budiPhone): TestResponse
{
    $budi = participantId($hostToken, 'Budi');

    return match ($change) {
        'a new friend joins' => test()->withCookies(newPhone($shareUrl))
            ->post($shareUrl.'/gabung', ['name' => 'Citra']),
        'Budi changes their picks' => test()->withCookies($budiPhone)
            ->put($shareUrl.'/pilihan', ['item_ids' => []]),
        'the host opens Koreksi' => test()->get(route('receipt.edit', $hostToken)),
        'the host edits the receipt' => test()->put(route('receipt.update', $hostToken), [
            'items' => [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 30_000]],
            'service' => 0, 'tax' => 0, 'discount' => 0, 'rounding' => 0, 'total' => 30_000,
        ]),
        'the host adds a friend' => test()->post(route('host.participants.store', $hostToken), ['name' => 'Citra']),
        'the host removes Budi' => test()->delete(route('host.participants.destroy', [$hostToken, $budi])),
        'the host opens the picks for Budi' => test()->get(route('host.picks.edit', [$hostToken, $budi])),
        'the host picks for Budi' => test()->put(route('host.picks.update', [$hostToken, $budi]), ['item_ids' => []]),
    };
}

it('keeps a locked bill exactly as it is', function (string $change) {
    [$hostToken, $shareUrl, $budiPhone] = lockedBill();
    $before = $this->get(route('host.show', $hostToken))->inertiaProps();

    tryToChange($change, $hostToken, $shareUrl, $budiPhone)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $after = $this->get(route('host.show', $hostToken))->inertiaProps();
    expect($after['participants'])->toBe($before['participants'])
        ->and($after['unassigned'])->toBe($before['unassigned'])
        ->and($after['bill']['total'])->toBe($before['bill']['total']);
})->with([
    'a new friend joins',
    'Budi changes their picks',
    'the host opens Koreksi',
    'the host edits the receipt',
    'the host adds a friend',
    'the host removes Budi',
    'the host opens the picks for Budi',
    'the host picks for Budi',
]);

it('tells the host why a locked bill cannot be changed', function () {
    [$hostToken] = lockedBill();

    $this->post(route('host.participants.store', $hostToken), ['name' => 'Citra'])
        ->assertRedirect(route('host.show', $hostToken))
        ->assertInertiaFlash('toast.message', 'Tagihan sedang dikunci. Buka kunci dulu untuk mengubahnya.');
});

it('tells a friend why a locked bill cannot be changed', function () {
    [, $shareUrl, $budiPhone] = lockedBill();

    $this->withCookies($budiPhone)->put($shareUrl.'/pilihan', ['item_ids' => []])
        ->assertRedirect($shareUrl)
        ->assertInertiaFlash('toast.message', 'Tagihan sudah dikunci host, jadi tidak bisa diubah lagi.');
});

it('shows friends how to pay only once the bill is locked', function () {
    $hostToken = openBill();
    $shareUrl = shareUrl($hostToken);
    [$bakso] = itemIds($shareUrl);
    $budiPhone = joinBill($shareUrl, 'Budi');
    $this->withCookies($budiPhone)->put($shareUrl.'/pilihan', ['item_ids' => [$bakso]]);
    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => 'BCA 1234567890']);

    $this->withCookies($budiPhone)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'open')
            ->where('bill.paymentInfo', null)
        );

    $this->post(route('host.lock.store', $hostToken));

    $this->withCookies($budiPhone)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'locked')
            ->where('bill.paymentInfo', 'BCA 1234567890')
        );
});

it('shows everyone who has paid', function () {
    [$hostToken, $shareUrl, $budiPhone] = lockedBill();
    markPaid($hostToken, 'Budi');

    $this->withCookies($budiPhone)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.isPaid', true)
            ->where('participants.0.isPaid', true)
            ->where('participants.1.isPaid', true)
        );
});
