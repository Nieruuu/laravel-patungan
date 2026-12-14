<?php

use Inertia\Testing\AssertableInertia as Assert;

it('lets the host add a friend who has no phone, numbering a name that is taken', function () {
    $hostToken = openBill(); // the host is called "Ani"

    $this->post(route('host.participants.store', $hostToken), ['name' => 'Citra'])
        ->assertRedirect(route('host.show', $hostToken));
    $this->post(route('host.participants.store', $hostToken), ['name' => 'Ani']);

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('participants.1.name', 'Citra')
            ->where('participants.2.name', 'Ani 2')
        );
});

it('needs a name to add a friend', function () {
    $hostToken = openBill();

    $this->post(route('host.participants.store', $hostToken), ['name' => ''])
        ->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
});

it('lets the host pick items for a friend', function () {
    $hostToken = openBill(workedExampleReceipt());
    [, $ayamBakar, $kentang] = itemIds(shareUrl($hostToken));
    $this->post(route('host.participants.store', $hostToken), ['name' => 'Budi']);
    $budi = participantId($hostToken, 'Budi');

    $this->put(route('host.picks.update', [$hostToken, $budi]), ['item_ids' => [$ayamBakar, $kentang]])
        ->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.picks.edit', [$hostToken, $budi]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('host/pick-for')
            ->where('participant.name', 'Budi')
            ->where('participant.itemIds', [$ayamBakar, $kentang])
            ->where('participant.total', 80_500)
        );
});

it('refuses an item from another bill when the host picks for a friend', function () {
    $hostToken = openBill();
    [$otherBillsItem] = itemIds(shareUrl(openBill()));
    $ani = participantId($hostToken, 'Ani');

    $this->put(route('host.picks.update', [$hostToken, $ani]), ['item_ids' => [$otherBillsItem]])
        ->assertSessionHasErrors('item_ids.0');
});

it('does not let a host reach people on another bill', function () {
    $hostToken = openBill();
    $someoneElsesHost = participantId(openBill(), 'Ani');

    $this->get(route('host.picks.edit', [$hostToken, $someoneElsesHost]))
        ->assertNotFound();
});

it('lets the host remove someone, putting their items back up for grabs', function () {
    $hostToken = openBill();
    $shareUrl = shareUrl($hostToken);
    [$bakso] = itemIds($shareUrl);
    $budiPhone = joinBill($shareUrl, 'Budi');
    $this->withCookies($budiPhone)->put($shareUrl.'/pilihan', ['item_ids' => [$bakso]]);

    $this->delete(route('host.participants.destroy', [$hostToken, participantId($hostToken, 'Budi')]))
        ->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('participants', fn ($participants) => count($participants) === 1)
            ->where('unassigned.total', 25_000)
        );

    // Budi's phone is a new visitor again.
    $this->withCookies($budiPhone)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('me', null));
});

it('does not let the host remove themselves', function () {
    $hostToken = openBill();

    $this->delete(route('host.participants.destroy', [$hostToken, participantId($hostToken, 'Ani')]))
        ->assertForbidden();
});
