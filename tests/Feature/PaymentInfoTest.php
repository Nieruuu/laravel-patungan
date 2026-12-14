<?php

use Inertia\Testing\AssertableInertia as Assert;

it('saves how to pay the host, keeping line breaks', function () {
    $hostToken = openBill();
    $paymentInfo = "BCA 1234567890\na.n. Ani Lestari";

    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => $paymentInfo])
        ->assertRedirect(route('host.show', $hostToken));

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.paymentInfo', $paymentInfo));
});

it('lets the host clear the payment info', function () {
    $hostToken = openBill();
    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => 'Transfer ke BCA']);

    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => '']);

    $this->get(route('host.show', $hostToken))
        ->assertInertia(fn (Assert $page) => $page->where('bill.paymentInfo', null));
});

it('keeps the payment info to 500 characters', function () {
    $hostToken = openBill();

    $this->put(route('host.payment-info.update', $hostToken), ['payment_info' => str_repeat('a', 501)])
        ->assertSessionHasErrors(['payment_info' => 'Info cara bayar maksimal 500 karakter.']);
});
