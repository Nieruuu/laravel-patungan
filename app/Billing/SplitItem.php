<?php

namespace App\Billing;

use InvalidArgumentException;

/**
 * One line of the receipt and the people who ate it.
 */
final readonly class SplitItem
{
    /**
     * @param  int  $price  In whole rupiah.
     * @param  list<int|string>  $pickedBy  Keys of the participants who picked this item.
     */
    public function __construct(
        public int $price,
        public array $pickedBy = [],
    ) {
        if ($price < 0) {
            throw new InvalidArgumentException("An item cannot cost less than zero, got {$price}.");
        }
    }
}
