<?php

use App\Billing\BillCalculator;
use App\Billing\Charges;
use App\Billing\SplitItem;

it('charges one person the price of the item they picked', function () {
    $split = (new BillCalculator)->split(
        participants: ['ani'],
        items: [new SplitItem(price: 25_000, pickedBy: ['ani'])],
    );

    expect($split->totalFor('ani'))->toBe(25_000);
});

it('splits a shared item equally, giving leftover rupiah to whoever joined first', function () {
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi', 'cici'],
        items: [new SplitItem(price: 10_000, pickedBy: ['cici', 'budi', 'ani'])],
    );

    expect($split->totalFor('ani'))->toBe(3_334)
        ->and($split->totalFor('budi'))->toBe(3_333)
        ->and($split->totalFor('cici'))->toBe(3_333);
});

it('matches the worked example from the design document', function () {
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi'],
        items: [
            new SplitItem(price: 30_000, pickedBy: ['ani']),    // nasi goreng
            new SplitItem(price: 50_000, pickedBy: ['budi']),   // ayam bakar
            new SplitItem(price: 20_000, pickedBy: ['ani', 'budi']), // kentang
        ],
        charges: new Charges(service: 5_000, tax: 10_000),
    );

    expect($split->totalFor('ani'))->toBe(46_000)
        ->and($split->totalFor('budi'))->toBe(69_000);
});

it('gives leftover rupiah of the extra charge to the largest fraction', function () {
    // Exact shares of 1.001 are 100,1 / 200,2 / 700,7: Cici's ,7 is the largest.
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi', 'cici'],
        items: [
            new SplitItem(price: 10_000, pickedBy: ['ani']),
            new SplitItem(price: 20_000, pickedBy: ['budi']),
            new SplitItem(price: 70_000, pickedBy: ['cici']),
        ],
        charges: new Charges(service: 1_001),
    );

    expect($split->totalFor('ani'))->toBe(10_100)
        ->and($split->totalFor('budi'))->toBe(20_200)
        ->and($split->totalFor('cici'))->toBe(70_701);
});

it('breaks a tie between equal fractions in favour of whoever joined first', function () {
    // Everyone's exact share of 1.000 is 333,33...: a three-way tie.
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi', 'cici'],
        items: [
            new SplitItem(price: 10_000, pickedBy: ['cici']),
            new SplitItem(price: 10_000, pickedBy: ['budi']),
            new SplitItem(price: 10_000, pickedBy: ['ani']),
        ],
        charges: new Charges(tax: 1_000),
    );

    expect($split->totalFor('ani'))->toBe(10_334)
        ->and($split->totalFor('budi'))->toBe(10_333)
        ->and($split->totalFor('cici'))->toBe(10_333);
});

it('splits a negative extra charge when the discount is bigger than everything else', function () {
    // Exact shares of -1.000 are -333,33... each. Rounded down that is
    // -334 each (-1.002), so 2 rupiah go back to the first two to join.
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi', 'cici'],
        items: [new SplitItem(price: 30_000, pickedBy: ['ani', 'budi', 'cici'])],
        charges: new Charges(discount: 1_000),
    );

    expect($split->totalFor('ani'))->toBe(9_667)
        ->and($split->totalFor('budi'))->toBe(9_667)
        ->and($split->totalFor('cici'))->toBe(9_666);
});

it('keeps items nobody picked yet, with their part of the extra charge, as unassigned', function () {
    // The 8.000 extra charge is split over all 80.000 of items:
    // 3.000 for Ani's nasi goreng, 5.000 for the ayam bakar nobody picked.
    $split = (new BillCalculator)->split(
        participants: ['ani'],
        items: [
            new SplitItem(price: 30_000, pickedBy: ['ani']),
            new SplitItem(price: 50_000, pickedBy: []),
        ],
        charges: new Charges(service: 8_000),
    );

    expect($split->totalFor('ani'))->toBe(33_000)
        ->and($split->unassigned())->toBe(55_000);
});

it('charges nothing to someone who has not picked anything yet', function () {
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi'],
        items: [new SplitItem(price: 30_000, pickedBy: ['ani'])],
        charges: new Charges(service: 3_000),
    );

    expect($split->totalFor('ani'))->toBe(33_000)
        ->and($split->totalFor('budi'))->toBe(0);
});

it('always adds up to the receipt total, to the last rupiah', function (array $items, Charges $charges, int $receiptTotal) {
    $split = (new BillCalculator)->split(
        participants: ['ani', 'budi', 'cici', 'dedi'],
        items: $items,
        charges: $charges,
    );

    $sum = $split->totalFor('ani') + $split->totalFor('budi')
        + $split->totalFor('cici') + $split->totalFor('dedi')
        + $split->unassigned();

    expect($sum)->toBe($receiptTotal);
})->with([
    'awkward prices and every charge' => [
        [
            new SplitItem(price: 17_999, pickedBy: ['ani', 'budi', 'cici']),
            new SplitItem(price: 23_501, pickedBy: ['budi', 'dedi']),
            new SplitItem(price: 9_997, pickedBy: ['ani', 'budi', 'cici', 'dedi']),
            new SplitItem(price: 1, pickedBy: ['cici']),
        ],
        new Charges(service: 2_575, tax: 5_665, discount: 1_234, rounding: -3),
        58_501, // 51.498 of items + 7.003 extra
    ],
    'discount bigger than service and tax' => [
        [
            new SplitItem(price: 33_333, pickedBy: ['ani', 'dedi']),
            new SplitItem(price: 11_111, pickedBy: ['budi', 'cici', 'dedi']),
        ],
        new Charges(service: 1_000, tax: 2_000, discount: 10_000),
        37_444, // 44.444 of items - 7.000 extra
    ],
    'some items not picked yet' => [
        [
            new SplitItem(price: 12_345, pickedBy: ['ani']),
            new SplitItem(price: 67_890, pickedBy: []),
            new SplitItem(price: 5_555, pickedBy: ['budi', 'cici']),
        ],
        new Charges(service: 4_321, rounding: 2),
        90_113, // 85.790 of items + 4.323 extra
    ],
]);

it('rejects an item picked by someone who is not a participant', function () {
    (new BillCalculator)->split(
        participants: ['ani'],
        items: [new SplitItem(price: 10_000, pickedBy: ['ani', 'zaki'])],
    );
})->throws(InvalidArgumentException::class, 'zaki');

it('rejects an item with a negative price', function () {
    new SplitItem(price: -1);
})->throws(InvalidArgumentException::class);

it('rejects an extra charge when every item is free', function () {
    (new BillCalculator)->split(
        participants: ['ani'],
        items: [new SplitItem(price: 0, pickedBy: ['ani'])],
        charges: new Charges(service: 1_000),
    );
})->throws(InvalidArgumentException::class);

it('accepts free items when there is no extra charge', function () {
    $split = (new BillCalculator)->split(
        participants: ['ani'],
        items: [new SplitItem(price: 0, pickedBy: ['ani'])],
    );

    expect($split->totalFor('ani'))->toBe(0);
});
