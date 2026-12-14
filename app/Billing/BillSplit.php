<?php

namespace App\Billing;

/**
 * The result of splitting a bill: how much each participant owes.
 */
final readonly class BillSplit
{
    /**
     * @param  array<int|string, int>  $totals  Amount owed, keyed by participant.
     * @param  int  $unassigned  Items nobody picked yet, with their part of the extra charge.
     */
    public function __construct(
        private array $totals,
        private int $unassigned,
    ) {}

    public function totalFor(int|string $participant): int
    {
        return $this->totals[$participant];
    }

    public function unassigned(): int
    {
        return $this->unassigned;
    }
}
