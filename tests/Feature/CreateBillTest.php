<?php

use Inertia\Testing\AssertableInertia as Assert;

it('starts a bill and sends the host to the receipt check', function () {
    $this->followingRedirects()
        ->post(route('bills.store'), [
            'title' => 'Makan Bakso Jumat',
            'host_name' => 'Ani',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('receipt/edit')
            ->where('bill.title', 'Makan Bakso Jumat')
            ->where('bill.items', [])
        );
});

it('needs a title and the host name', function () {
    $this->post(route('bills.store'), ['title' => '', 'host_name' => ''])
        ->assertSessionHasErrors(['title', 'host_name']);
});

it('explains validation errors in Indonesian', function () {
    $this->post(route('bills.store'), ['title' => '', 'host_name' => str_repeat('a', 41)])
        ->assertSessionHasErrors([
            'title' => 'Judul acara wajib diisi.',
            'host_name' => 'Namamu maksimal 40 karakter.',
        ]);
});
