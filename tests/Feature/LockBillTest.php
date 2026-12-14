<?php

use Inertia\Testing\AssertableInertia as Assert;

it('locks the bill once every item has been picked', function () {
    $hostToken = openBill();
    [$bakso] = itemIds(shareUrl($hostToken));
    $this->put(route('host.picks.update', [$hostToken, participantId($hostToken, 'Ani')]), ['item_ids' => [$bakso]]);

    $this->post(route('host.lock.store', $hostToken))
        ->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.status', 'locked'));
});

it('does not lock the bill while an item has not been picked', function () {
    $hostToken = openBill();

    $this->post(route('host.lock.store', $hostToken))
        ->assertSessionHasErrors(['bill' => 'Masih ada item yang belum diambil.']);

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.status', 'open'));
});

it('lets the host tick who has paid once the bill is locked', function () {
    [$hostToken] = lockedBill();

    markPaid($hostToken, 'Budi')->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page
            ->where('participants.0.name', 'Ani')
            ->where('participants.0.isPaid', true) // the host paid the restaurant
            ->where('participants.1.name', 'Budi')
            ->where('participants.1.isPaid', true)
        );
});

it('does not mark anyone as paid before the bill is locked', function () {
    $hostToken = openBill();
    joinBill(shareUrl($hostToken), 'Budi');

    markPaid($hostToken, 'Budi')->assertForbidden();
});

it('unlocks the bill so people can change their picks again', function () {
    [$hostToken] = lockedBill();

    $this->delete(route('host.lock.destroy', $hostToken))
        ->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.status', 'open'));
});

it('does not unlock the bill while someone is marked as paid', function () {
    [$hostToken] = lockedBill();
    markPaid($hostToken, 'Budi');

    $this->delete(route('host.lock.destroy', $hostToken))
        ->assertSessionHasErrors(['bill' => 'Batalkan tanda lunas dulu untuk membuka kunci.']);

    markPaid($hostToken, 'Budi', paid: false);

    $this->delete(route('host.lock.destroy', $hostToken))->assertSessionHasNoErrors();
});
