<?php

use Inertia\Testing\AssertableInertia as Assert;

it('splits the worked example from the design document', function () {
    $hostToken = openBill([
        'items' => [
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            ['name' => 'Ayam bakar', 'quantity' => 1, 'price' => 50_000],
            ['name' => 'Kentang', 'quantity' => 1, 'price' => 20_000],
        ],
        'service' => 5_000,
        'tax' => 10_000,
        'total' => 115_000,
    ]);
    $shareUrl = shareUrl($hostToken);
    [$nasiGoreng, $ayamBakar, $kentang] = itemIds($shareUrl);

    $ani = hostPhone($hostToken);
    $budi = joinBill($shareUrl, 'Budi');

    $this->withCookies($ani)->put($shareUrl.'/pilihan', ['item_ids' => [$nasiGoreng, $kentang]]);
    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => [$ayamBakar, $kentang]]);

    $this->withCookies($budi)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.name', 'Budi')
            ->where('me.total', 69_000)
            ->where('me.itemIds', [$ayamBakar, $kentang])
            ->where('participants.0.name', 'Ani')
            ->where('participants.0.total', 46_000)
            ->where('participants.1.name', 'Budi')
            ->where('participants.1.total', 69_000)
            ->where('unassigned', 0)
        );
});

it('shows what nobody has picked yet', function () {
    $hostToken = openBill([
        'items' => [
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            ['name' => 'Ayam bakar', 'quantity' => 1, 'price' => 50_000],
        ],
        'service' => 8_000,
        'total' => 88_000,
    ]);
    $shareUrl = shareUrl($hostToken);
    [$nasiGoreng] = itemIds($shareUrl);

    $budi = joinBill($shareUrl, 'Budi');
    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => [$nasiGoreng]]);

    // Budi pays only for his nasi goreng and its part of the service charge.
    $this->withCookies($budi)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.total', 33_000)
            ->where('unassigned', 55_000)
        );
});

it('lets someone change their mind and pick nothing', function () {
    $shareUrl = shareUrl(openBill());
    [$bakso] = itemIds($shareUrl);
    $budi = joinBill($shareUrl, 'Budi');

    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => [$bakso]]);
    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => []]);

    $this->withCookies($budi)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.itemIds', [])
            ->where('me.total', 0)
        );
});

it('refuses an item from another bill', function () {
    $shareUrl = shareUrl(openBill());
    [$otherBillsItem] = itemIds(shareUrl(openBill()));
    $budi = joinBill($shareUrl, 'Budi');

    $this->withCookies($budi)
        ->put($shareUrl.'/pilihan', ['item_ids' => [$otherBillsItem]])
        ->assertSessionHasErrors(['item_ids.0' => 'Item ini sudah tidak ada di struk. Muat ulang halaman.']);
});

it('refuses picks from a phone that has not joined', function () {
    $shareUrl = shareUrl(openBill());
    [$bakso] = itemIds($shareUrl);

    $this->withCookies(newPhone($shareUrl))
        ->put($shareUrl.'/pilihan', ['item_ids' => [$bakso]])
        ->assertForbidden();
});

it('gives the host a way back to their host page', function () {
    $hostToken = openBill();
    $shareUrl = shareUrl($hostToken);

    $this->withCookies(hostPhone($hostToken))->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.name', 'Ani')
            ->where('hostUrl', route('host.show', $hostToken))
        );

    $this->withCookies(joinBill($shareUrl, 'Budi'))->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('hostUrl', null));
});
