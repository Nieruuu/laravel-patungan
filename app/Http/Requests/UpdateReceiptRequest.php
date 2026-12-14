<?php

namespace App\Http\Requests;

use App\Billing\Charges;
use App\Billing\Rupiah;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateReceiptRequest extends FormRequest
{
    private const MAX_AMOUNT = 100_000_000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $amount = ['required', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT];

        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.name' => ['required', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.price' => $amount,
            'service' => $amount,
            'tax' => $amount,
            'discount' => $amount,
            'rounding' => ['required', 'integer', 'min:-100000', 'max:100000'],
            'total' => $amount,
        ];
    }

    /**
     * Checks that need the whole receipt, run after the rules above pass.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $itemsTotal = $this->itemsTotal();
                $extra = $this->charges()->extra();

                if ($itemsTotal === 0 && $extra !== 0) {
                    $validator->errors()->add('service', 'Biaya tambahan tidak bisa dibagi kalau semua item gratis.');

                    return;
                }

                $this->checkAddsUpToTotal($validator, $itemsTotal + $extra);
            },
        ];
    }

    /**
     * Link patungan can only be made when items + extra = receipt total.
     */
    private function checkAddsUpToTotal(Validator $validator, int $sum): void
    {
        $total = $this->integer('total');
        $difference = $total - $sum;

        if ($difference === 0) {
            return;
        }

        $validator->errors()->add('total', sprintf(
            'Item dan biaya berjumlah %s, sedangkan total struk %s: %s %s.',
            Rupiah::format($sum),
            Rupiah::format($total),
            $difference > 0 ? 'kurang' : 'lebih',
            Rupiah::format(abs($difference)),
        ));
    }

    private function itemsTotal(): int
    {
        return array_sum(array_column($this->lines(), 'price'));
    }

    /**
     * The validated receipt, with every amount as a whole number.
     * Forms may send "25000" as text; the rest of the app gets 25000.
     *
     * @return array{
     *     items: list<array{id: int|null, name: string, quantity: int, price: int}>,
     *     service: int, tax: int, discount: int, rounding: int, total: int,
     * }
     */
    public function receipt(): array
    {
        return [
            'items' => $this->lines(),
            'service' => $this->integer('service'),
            'tax' => $this->integer('tax'),
            'discount' => $this->integer('discount'),
            'rounding' => $this->integer('rounding'),
            'total' => $this->integer('total'),
        ];
    }

    /**
     * @return list<array{id: int|null, name: string, quantity: int, price: int}>
     */
    private function lines(): array
    {
        $lines = [];

        foreach (array_keys($this->array('items')) as $index) {
            $lines[] = [
                'id' => $this->filled("items.{$index}.id") ? $this->integer("items.{$index}.id") : null,
                'name' => $this->string("items.{$index}.name")->toString(),
                'quantity' => $this->integer("items.{$index}.quantity"),
                'price' => $this->integer("items.{$index}.price"),
            ];
        }

        return $lines;
    }

    private function charges(): Charges
    {
        return new Charges(
            service: $this->integer('service'),
            tax: $this->integer('tax'),
            discount: $this->integer('discount'),
            rounding: $this->integer('rounding'),
        );
    }
}
