<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Money;

class TaxCalculationAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'TaxCalculationAgent';
    }

    /**
     * Calculate line items, GST split (CGST+SGST vs IGST), and invoice totals deterministically.
     */
    public function calculate(
        array $items,
        bool $isGstApplicable,
        string $companyStateCode,
        string $placeOfSupplyCode,
        string $currency = 'INR'
    ): array {
        $taxMode = 'none';
        if ($isGstApplicable) {
            $compCode = trim($companyStateCode);
            $posCode = trim($placeOfSupplyCode);
            if ($compCode !== '' && $posCode !== '' && $compCode !== $posCode) {
                $taxMode = 'inter_state';
            } else {
                $taxMode = 'intra_state';
            }
        }

        $calculatedItems = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxableTotal = 0.0;
        $cgstTotal = 0.0;
        $sgstTotal = 0.0;
        $igstTotal = 0.0;

        foreach ($items as $idx => $item) {
            $qty = max(0.0, (float)($item['quantity'] ?? 1));
            $unitPrice = Money::round((float)($item['unit_price'] ?? 0));
            $lineGross = Money::round($qty * $unitPrice);
            $discount = Money::round((float)($item['discount'] ?? $item['discount_amount'] ?? 0));
            if ($discount > $lineGross) {
                $discount = $lineGross;
            }
            $taxable = Money::round($lineGross - $discount);

            $gstRate = $isGstApplicable ? Money::round((float)($item['gst_rate'] ?? $item['gst_percentage'] ?? 0)) : 0.0;
            $cgstRate = 0.0;
            $sgstRate = 0.0;
            $igstRate = 0.0;
            $cgstAmt = 0.0;
            $sgstAmt = 0.0;
            $igstAmt = 0.0;

            if ($isGstApplicable && $gstRate > 0) {
                if ($taxMode === 'intra_state') {
                    $cgstRate = Money::round($gstRate / 2);
                    $sgstRate = Money::round($gstRate / 2);
                    $cgstAmt = Money::round($taxable * ($cgstRate / 100));
                    $sgstAmt = Money::round($taxable * ($sgstRate / 100));
                } else {
                    $igstRate = $gstRate;
                    $igstAmt = Money::round($taxable * ($igstRate / 100));
                }
            }

            $lineTotal = Money::round($taxable + $cgstAmt + $sgstAmt + $igstAmt);

            $subtotal = Money::round($subtotal + $lineGross);
            $discountTotal = Money::round($discountTotal + $discount);
            $taxableTotal = Money::round($taxableTotal + $taxable);
            $cgstTotal = Money::round($cgstTotal + $cgstAmt);
            $sgstTotal = Money::round($sgstTotal + $sgstAmt);
            $igstTotal = Money::round($igstTotal + $igstAmt);

            $calculatedItems[] = [
                'service_id' => $item['service_id'] ?? null,
                'service_name' => (string)($item['service_name'] ?? 'Service'),
                'description' => (string)($item['description'] ?? $item['service_description'] ?? ''),
                'hsn_sac_code' => (string)($item['hsn_sac_code'] ?? ''),
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'taxable_amount' => $taxable,
                'gst_rate' => $gstRate,
                'cgst_rate' => $cgstRate,
                'cgst_amount' => $cgstAmt,
                'sgst_rate' => $sgstRate,
                'sgst_amount' => $sgstAmt,
                'igst_rate' => $igstRate,
                'igst_amount' => $igstAmt,
                'line_total' => $lineTotal,
                'sort_order' => $idx + 1,
            ];
        }

        $taxTotal = Money::round($cgstTotal + $sgstTotal + $igstTotal);
        $rawGrand = Money::round($taxableTotal + $taxTotal);
        $roundedGrand = Money::round($rawGrand, 0);
        $roundOff = Money::round($roundedGrand - $rawGrand);

        return [
            'tax_mode' => $taxMode,
            'is_gst_applicable' => $isGstApplicable ? 1 : 0,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'taxable_amount' => $taxableTotal,
            'cgst_amount' => $cgstTotal,
            'sgst_amount' => $sgstTotal,
            'igst_amount' => $igstTotal,
            'tax_total' => $taxTotal,
            'round_off' => $roundOff,
            'grand_total' => $roundedGrand,
            'amount_in_words' => Money::inWords($roundedGrand, $currency),
            'items' => $calculatedItems,
        ];
    }
}
