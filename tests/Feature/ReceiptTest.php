<?php

use Inertia\Testing\AssertableInertia as Assert;

it('opens the bill once items and charges add up to the receipt total', function () {
    $token = startBill();

    $this->put(route('receipt.update', $token), [
        'items' => [
            ['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000],
            ['name' => 'Es teh', 'quantity' => 3, 'price' => 10_000],
        ],
        'service' => 2_750,
        'tax' => 3_000,
        'discount' => 0,
        'rounding' => 250,
        'total' => 41_000, // 35.000 of items + 6.000 extra
    ])->assertRedirect(route('host.show', $token));

    $this->get(route('receipt.edit', $token))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bill.status', 'open')
            ->where('bill.total', 41_000)
            // "Es teh x3" becomes one row per glass.
            ->where('bill.items', fn ($items) => collect($items)
                ->map(fn ($item) => [$item['name'], $item['price']])
                ->all() === [
                    ['Bakso urat', 25_000],
                    ['Es teh', 3_334],
                    ['Es teh', 3_333],
                    ['Es teh', 3_333],
                ])
        );
});

it('refuses to open the bill when the numbers do not add up', function (int $total, string $message) {
    $token = startBill();

    $this->put(route('receipt.update', $token), [
        'items' => [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]],
        'service' => 0,
        'tax' => 0,
        'discount' => 0,
        'rounding' => 0,
        'total' => $total,
    ])->assertSessionHasErrors(['total' => $message]);

    $this->get(route('receipt.edit', $token))
        ->assertInertia(fn (Assert $page) => $page->where('bill.status', 'review'));
})->with([
    'something is missing' => [27_000, 'Item dan biaya berjumlah Rp25.000, sedangkan total struk Rp27.000: kurang Rp2.000.'],
    'something is too much' => [24_000, 'Item dan biaya berjumlah Rp25.000, sedangkan total struk Rp24.000: lebih Rp1.000.'],
]);

it('refuses an extra charge when every item is free', function () {
    $token = startBill();

    $this->put(route('receipt.update', $token), [
        'items' => [['name' => 'Air mineral', 'quantity' => 1, 'price' => 0]],
        'service' => 1_000,
        'tax' => 0,
        'discount' => 0,
        'rounding' => 0,
        'total' => 1_000,
    ])->assertSessionHasErrors(['service' => 'Biaya tambahan tidak bisa dibagi kalau semua item gratis.']);
});

it('keeps picks on items the host edits, and drops picks on items the host removes', function () {
    $hostToken = openBill([
        'items' => [
            ['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000],
            ['name' => 'Es teh', 'quantity' => 1, 'price' => 5_000],
        ],
        'total' => 30_000,
    ]);
    $shareUrl = shareUrl($hostToken);
    [$bakso, $esTeh] = itemIds($shareUrl);
    $budi = joinBill($shareUrl, 'Budi');
    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => [$bakso, $esTeh]]);

    // The host fixes the bakso's name and price, and removes the es teh.
    $this->put(route('receipt.update', $hostToken), [
        'items' => [['id' => $bakso, 'name' => 'Bakso urat besar', 'quantity' => 1, 'price' => 28_000]],
        'service' => 0,
        'tax' => 0,
        'discount' => 0,
        'rounding' => 0,
        'total' => 28_000,
    ])->assertSessionHasNoErrors();

    $this->withCookies($budi)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.itemIds', [$bakso])
            ->where('me.total', 28_000)
        );
});
