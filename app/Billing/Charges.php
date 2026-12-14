<?php

namespace App\Billing;

/**
 * Everything on the receipt that is not an item, in whole rupiah.
 */
final readonly class Charges
{
    public function __construct(
        public int $service = 0,
        public int $tax = 0,
        public int $discount = 0,
        public int $rounding = 0,
    ) {}

    /**
     * Rule 3: the amount added on top of the items. Negative when the
     * discount is bigger than everything else.
     */
    public function extra(): int
    {
        return $this->service + $this->tax - $this->discount + $this->rounding;
    }
}
