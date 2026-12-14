<?php

use Inertia\Testing\AssertableInertia as Assert;

it('shows friends the items once the host shares the link', function () {
    $token = openBill([
        'items' => [
            ['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000],
            ['name' => 'Es teh', 'quantity' => 2, 'price' => 10_000],
        ],
        'total' => 35_000,
    ]);

    $this->get(shareUrl($token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/show')
            ->where('bill.title', 'Makan Bakso')
            ->has('bill.items', 3)
            ->where('bill.items.1.name', 'Es teh')
            ->where('bill.items.1.price', 5_000)
        );
});

it('shows a 404 page for a link that does not exist', function () {
    $this->get(route('bills.show', 'tidakada12'))->assertNotFound();
});
