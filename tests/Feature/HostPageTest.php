<?php

use Inertia\Testing\AssertableInertia as Assert;

it('shows the host what everyone owes and what nobody has picked', function () {
    $hostToken = openBill(workedExampleReceipt());
    $shareUrl = shareUrl($hostToken);
    [$nasiGoreng, $ayamBakar, $kentang] = itemIds($shareUrl);

    $budi = joinBill($shareUrl, 'Budi');
    $this->withCookies($budi)->put($shareUrl.'/pilihan', ['item_ids' => [$ayamBakar, $kentang]]);

    // Budi: 70.000 of items plus 70% of the 15.000 extra.
    // Nobody has the nasi goreng yet: 30.000 plus its 4.500 share.
    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->component('host/show')
            ->where('bill.status', 'open')
            ->where('bill.total', 115_000)
            ->where('participants.0.name', 'Ani')
            ->where('participants.0.isHost', true)
            ->where('participants.0.total', 0)
            ->where('participants.1.name', 'Budi')
            ->where('participants.1.isHost', false)
            ->where('participants.1.total', 80_500)
            ->where('unassigned.total', 34_500)
            ->where('unassigned.items', [
                ['id' => $nasiGoreng, 'name' => 'Nasi goreng', 'price' => 30_000],
            ])
        );
});
