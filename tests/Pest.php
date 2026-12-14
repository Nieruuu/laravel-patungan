<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the whole Laravel app and get a fresh database
| for every test. Unit tests (tests/Unit) stay plain PHP: fast and
| without a database, which is where BillCalculator's tests will live.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Start a bill the way a host does, through the home page form,
 * and return the secret host token from the link they are sent to.
 */
function startBill(string $title = 'Makan Bakso', string $hostName = 'Ani'): string
{
    $location = test()->post(route('bills.store'), [
        'title' => $title,
        'host_name' => $hostName,
    ])->headers->get('Location');

    return Str::between($location, '/kelola/', '/koreksi');
}

/**
 * Start a bill and save its receipt, so friends can open the link.
 * Returns the secret host token.
 *
 * @param  array<string, mixed>  $receipt
 */
function openBill(array $receipt = []): string
{
    $token = startBill();

    test()->put(route('receipt.update', $token), [
        'items' => [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]],
        'service' => 0,
        'tax' => 0,
        'discount' => 0,
        'rounding' => 0,
        'total' => 25_000,
        ...$receipt,
    ])->assertSessionHasNoErrors();

    return $token;
}

/**
 * The public link the host shares, read from the host page.
 */
function shareUrl(string $hostToken): string
{
    return test()->get(route('host.show', $hostToken))->inertiaProps('shareUrl');
}
