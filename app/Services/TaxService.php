<?php

namespace App\Services;

use App\Models\TaxRate;

class TaxService
{
    /**
     * Compute tax base, tax amount, and gross total for a single invoice line.
     *
     * @return array{base: float, tax: float, total: float}
     */
    public function line(float $quantity, float $unitPrice, float $discount, ?TaxRate $rate): array
    {
        $netLine = max(0.0, ($quantity * $unitPrice) - $discount);

        if (!$rate || (float) $rate->rate <= 0) {
            return [
                'base' => round($netLine, 3),
                'tax' => 0.0,
                'total' => round($netLine, 3),
            ];
        }

        $ratePct = (float) $rate->rate;

        if ($rate->is_inclusive) {
            $base = $netLine / (1 + ($ratePct / 100));
            $tax = $netLine - $base;

            return [
                'base' => round($base, 3),
                'tax' => round($tax, 3),
                'total' => round($netLine, 3),
            ];
        }

        $tax = $netLine * ($ratePct / 100);

        return [
            'base' => round($netLine, 3),
            'tax' => round($tax, 3),
            'total' => round($netLine + $tax, 3),
        ];
    }

    /**
     * Aggregate line-level tax calculations into invoice header totals.
     *
     * @param  array<int, array{quantity: float|int, unit_price: float|int, discount?: float|int, tax_rate?: ?TaxRate}>  $lines
     * @return array{subtotal: float, discount: float, tax: float, total: float}
     */
    public function totals(array $lines): array
    {
        $subtotal = 0.0;
        $discount = 0.0;
        $tax = 0.0;
        $total = 0.0;

        foreach ($lines as $l) {
            $qty = (float) ($l['quantity'] ?? 0);
            $price = (float) ($l['unit_price'] ?? 0);
            $disc = (float) ($l['discount'] ?? 0);
            $rate = $l['tax_rate'] ?? null;

            $calc = $this->line($qty, $price, $disc, $rate);
            $subtotal += $calc['base'];
            $discount += $disc;
            $tax += $calc['tax'];
            $total += $calc['total'];
        }

        return [
            'subtotal' => round($subtotal, 3),
            'discount' => round($discount, 3),
            'tax' => round($tax, 3),
            'total' => round($total, 3),
        ];
    }
}
