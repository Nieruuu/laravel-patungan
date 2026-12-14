<?php

use App\Receipts\ReceiptReader;
use App\Receipts\ScannedReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeReceiptReader;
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

/*
| Every phone remembers who it is on a bill with one cookie. Tests pass
| these cookies around to act as different people: Ani's phone, Budi's...
*/

function billCookieName(string $shareUrl): string
{
    return 'patungan_'.Str::afterLast($shareUrl, '/');
}

/**
 * A phone that has never opened this bill.
 *
 * @return array<string, string>
 */
function newPhone(string $shareUrl): array
{
    return [billCookieName($shareUrl) => ''];
}

/**
 * Join a bill from a new phone, and return the cookies that phone keeps.
 *
 * @return array<string, string>
 */
function joinBill(string $shareUrl, string $name): array
{
    $cookieName = billCookieName($shareUrl);

    $response = test()->withCookies(newPhone($shareUrl))
        ->post($shareUrl.'/gabung', ['name' => $name])
        ->assertSessionHasNoErrors();

    return [$cookieName => $response->getCookie($cookieName)->getValue()];
}

/**
 * Open the host page like the host does, and return the cookies their
 * phone keeps, so the host can pick items too.
 *
 * @return array<string, string>
 */
function hostPhone(string $hostToken): array
{
    $cookieName = billCookieName(shareUrl($hostToken));

    $response = test()->get(route('host.show', $hostToken));

    return [$cookieName => $response->getCookie($cookieName)->getValue()];
}

/**
 * The ids of the items on a shared bill, in receipt order.
 *
 * @return list<int>
 */
function itemIds(string $shareUrl): array
{
    return array_column(test()->get($shareUrl)->inertiaProps('bill.items'), 'id');
}

/**
 * The receipt from the worked example in the design document:
 * items 100.000 plus 15.000 service and tax.
 *
 * @return array<string, mixed>
 */
function workedExampleReceipt(): array
{
    return [
        'items' => [
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            ['name' => 'Ayam bakar', 'quantity' => 1, 'price' => 50_000],
            ['name' => 'Kentang', 'quantity' => 1, 'price' => 20_000],
        ],
        'service' => 5_000,
        'tax' => 10_000,
        'total' => 115_000,
    ];
}

/**
 * The id of someone on the bill, as the host page lists them.
 */
function participantId(string $hostToken, string $name): int
{
    $participants = test()->get(route('host.show', $hostToken))->inertiaProps('participants');

    return collect($participants)->firstWhere('name', $name)['id'];
}

/**
 * A bill Ani has locked, after Budi picked the bakso.
 *
 * @return array{string, string, array<string, string>} The host token, the shared link and Budi's phone.
 */
function lockedBill(): array
{
    $hostToken = openBill();
    $shareUrl = shareUrl($hostToken);
    [$bakso] = itemIds($shareUrl);

    $budiPhone = joinBill($shareUrl, 'Budi');
    test()->withCookies($budiPhone)->put($shareUrl.'/pilihan', ['item_ids' => [$bakso]]);
    test()->post(route('host.lock.store', $hostToken))->assertSessionHasNoErrors();

    return [$hostToken, $shareUrl, $budiPhone];
}

function markPaid(string $hostToken, string $name, bool $paid = true): TestResponse
{
    return test()->put(
        route('host.paid.update', [$hostToken, participantId($hostToken, $name)]),
        ['paid' => $paid],
    );
}

/**
 * Make the AI "read" this receipt from any photo, or fail when given null.
 */
function readerReturns(?ScannedReceipt $receipt): void
{
    app()->instance(ReceiptReader::class, new FakeReceiptReader($receipt));
}

/**
 * Send a receipt photo from the home page.
 */
function uploadReceiptPhoto(?UploadedFile $photo = null): TestResponse
{
    return test()->post(route('receipt.photo.store'), [
        'title' => 'Makan Malam',
        'host_name' => 'Ani',
        'photo' => $photo ?? UploadedFile::fake()->image('struk.jpg', 800, 1200),
    ]);
}

/**
 * Start a bill from a receipt photo and return the secret host token
 * from the waiting page the host is sent to.
 */
function startBillFromPhoto(): string
{
    $location = uploadReceiptPhoto()->headers->get('Location');

    return Str::between($location, '/kelola/', '/membaca');
}
