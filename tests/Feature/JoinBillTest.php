<?php

use Inertia\Testing\AssertableInertia as Assert;

it('asks a new visitor for their name, suggesting a guest name', function () {
    $shareUrl = shareUrl(openBill());

    $this->withCookies(newPhone($shareUrl))
        ->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me', null)
            ->where('suggestedName', 'Tamu 1')
        );
});

it('remembers the phone of someone who joins', function () {
    $shareUrl = shareUrl(openBill());

    $budi = joinBill($shareUrl, 'Budi');

    $this->withCookies($budi)
        ->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('me.name', 'Budi'));
});

it('adds a number to a name that is already taken, ignoring capitals', function () {
    $shareUrl = shareUrl(openBill()); // the host is called "Ani"

    $secondAni = joinBill($shareUrl, 'ani');
    $thirdAni = joinBill($shareUrl, 'Ani');

    $this->withCookies($secondAni)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('me.name', 'ani 2'));
    $this->withCookies($thirdAni)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('me.name', 'Ani 3'));
});

it('suggests the next free guest name', function () {
    $shareUrl = shareUrl(openBill());
    joinBill($shareUrl, 'Tamu 1');

    $this->withCookies(newPhone($shareUrl))->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page->where('suggestedName', 'Tamu 2'));
});

it('does not add the same phone twice', function () {
    $shareUrl = shareUrl(openBill());
    $budi = joinBill($shareUrl, 'Budi');

    $this->withCookies($budi)->post($shareUrl.'/gabung', ['name' => 'Budi lagi']);

    $this->withCookies($budi)->get($shareUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.name', 'Budi')
            ->where('participants', fn ($participants) => count($participants) === 2)
        );
});

it('needs a name of at most 30 characters', function () {
    $shareUrl = shareUrl(openBill());

    $this->withCookies(newPhone($shareUrl))
        ->post($shareUrl.'/gabung', ['name' => str_repeat('a', 31)])
        ->assertSessionHasErrors(['name' => 'Nama maksimal 30 karakter.']);
});
