<?php

namespace App\Billing;

use InvalidArgumentException;

/**
 * Splits a receipt between participants, down to the last rupiah.
 *
 * Plain PHP with no database access, so every rule is easy to test.
 */
final class BillCalculator
{
    /**
     * @param  list<int|string>  $participants  Participant keys, in the order they joined.
     * @param  list<SplitItem>  $items
     */
    public function split(array $participants, array $items, Charges $charges = new Charges): BillSplit
    {
        // Rules 1 and 2: each person's subtotal is their share of the items.
        $subtotals = array_fill_keys($participants, 0);
        $unassignedSubtotal = 0;

        foreach ($items as $item) {
            $eaters = $this->inJoinOrder($item->pickedBy, $participants);

            if ($eaters === []) {
                $unassignedSubtotal += $item->price;

                continue;
            }

            $shares = $this->divideEqually($item->price, count($eaters));

            foreach ($eaters as $index => $participant) {
                $subtotals[$participant] += $shares[$index];
            }
        }

        // Rule 4: the extra charge follows the subtotals. Unassigned items
        // carry their part too, as the last weight, so nobody pays for
        // food that has not been picked yet.
        $extraShares = $this->divideProportionally(
            $charges->extra(),
            [...array_values($subtotals), $unassignedSubtotal],
        );

        $totals = [];

        foreach (array_keys($subtotals) as $index => $participant) {
            $totals[$participant] = $subtotals[$participant] + $extraShares[$index];
        }

        $unassigned = $unassignedSubtotal + $extraShares[count($subtotals)];

        return new BillSplit($totals, $unassigned);
    }

    /**
     * The people who picked an item, sorted by when they joined.
     *
     * @param  list<int|string>  $pickedBy
     * @param  list<int|string>  $participants
     * @return list<int|string>
     */
    private function inJoinOrder(array $pickedBy, array $participants): array
    {
        $strangers = array_diff($pickedBy, $participants);

        if ($strangers !== []) {
            throw new InvalidArgumentException(
                'An item was picked by someone who is not a participant: '.implode(', ', $strangers).'.',
            );
        }

        return array_values(array_intersect($participants, $pickedBy));
    }

    /**
     * Rule 1: divide an amount into equal whole-rupiah parts.
     * Leftover rupiah go one each to the first parts.
     *
     * Example: 10.000 into 3 parts is [3.334, 3.333, 3.333].
     *
     * @return list<int>
     */
    private function divideEqually(int $amount, int $parts): array
    {
        $base = intdiv($amount, $parts);
        $leftover = $amount % $parts;

        $shares = [];

        for ($i = 0; $i < $parts; $i++) {
            $shares[] = $i < $leftover ? $base + 1 : $base;
        }

        return $shares;
    }

    /**
     * Rule 4: divide an amount in proportion to the given weights.
     * Every share is rounded down, then the leftover rupiah go one each
     * to the largest fractions. On a tie, the earlier weight wins.
     *
     * Example: 1.001 by weights [10, 20, 70] is exactly [100,1; 200,2; 700,7],
     * which becomes [100, 200, 701].
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    private function divideProportionally(int $amount, array $weights): array
    {
        $totalWeight = array_sum($weights);

        if ($totalWeight === 0) {
            if ($amount !== 0) {
                throw new InvalidArgumentException('An extra charge cannot be split when every item is free.');
            }

            return array_fill(0, count($weights), 0);
        }

        $roundedDown = [];
        $fractions = [];

        foreach ($weights as $weight) {
            // Whole numbers only: share = amount × weight ÷ totalWeight,
            // and the remainder tells how big the dropped fraction was.
            $share = $this->floorDiv($amount * $weight, $totalWeight);

            $roundedDown[] = $share;
            $fractions[] = $amount * $weight - $share * $totalWeight;
        }

        $leftover = $amount - array_sum($roundedDown);

        arsort($fractions); // Largest fraction first; ties keep their order.
        $getsOneMore = array_slice(array_keys($fractions), 0, $leftover);

        $shares = [];

        foreach ($roundedDown as $index => $share) {
            $shares[] = in_array($index, $getsOneMore, true) ? $share + 1 : $share;
        }

        return $shares;
    }

    /**
     * Division that always rounds down, also for negative numbers.
     * PHP's intdiv() rounds towards zero instead: intdiv(-7, 2) is -3,
     * while rounding down gives -4.
     */
    private function floorDiv(int $dividend, int $divisor): int
    {
        $quotient = intdiv($dividend, $divisor);

        return $dividend % $divisor < 0 ? $quotient - 1 : $quotient;
    }
}
