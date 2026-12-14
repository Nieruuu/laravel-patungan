<?php

it('shows a 404 page for a host link that does not exist', function () {
    $this->post(route('bills.store'), ['title' => 'Makan Bakso', 'host_name' => 'Ani']);

    $this->get(route('receipt.edit', 'bukan-token-yang-benar'))
        ->assertNotFound();
});

it('sends the host back to the receipt check until the bill is open', function () {
    $token = startBill();

    $this->get(route('host.show', $token))
        ->assertRedirect(route('receipt.edit', $token));
});
