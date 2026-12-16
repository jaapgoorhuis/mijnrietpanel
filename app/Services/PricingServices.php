<?php

namespace App\Services;

use App\Models\PriceRules;
use App\Models\PanelType;
use App\Models\Surcharges;
use App\Models\Company;
use App\Models\Offerte;
use App\Models\Order;
use App\Models\OfferteSurcharge;
use App\Models\OrderSurcharge;

class PricingServices
{
    public function calculate($document, $lines = null, $company = null): array
    {
        $document->loadMissing(['user']);

        if ($document instanceof Order) {
            $document->loadMissing(['orderRules']);
        }



        $company = $company ?: Company::find($document->user->bedrijf_id);
        $lines = $lines ?: $this->getLines($document);

        $panelType = $this->getPanelType($document);

        $subtotal = 0;
        $lineTotals = [];

        $zaaglengtes = 0;
        $laybacks = 0;
        $nokafschuining = 0;
        $waterstops = 0;
        $vrijeruimte = 0;

        $zaaglengteToeslag = Surcharges::where('rule', 'zaaglengte')->first();

        foreach ($lines as $line) {
            $m2price = $line->price_per_m2;

            if ($m2price === null || (float) $m2price <= 0) {
                $m2price = $this->calculateM2Price($document, $company, $panelType);
            }

            $lineTotal = round(
                round((float) $line->m2, 2) * round((float) $m2price, 2),
                2
            );

            $lineTotals[$line->id] = $lineTotal;
            $subtotal += $lineTotal;

            if ((float) $line->lb > 0) {
                $laybacks += (int) $line->aantal;
            }

            if ((float) $line->nokafschuining > 0) {
                $nokafschuining += (int) $line->aantal;
            }

            if ((float) $line->vrije_ruimte_2 > 0) {
                $vrijeruimte += (int) $line->aantal;
            }

            if ($line->waterstops->isNotEmpty()) {
                $waterstops += $line->waterstops->count() * (int) $line->aantal;
            }

            if (
                $zaaglengteToeslag &&
                (float) $line->fillTotaleLengte < (float) $zaaglengteToeslag->number
            ) {
                $zaaglengtes += (int) $line->aantal;
            }
        }

        $totalM2 = $lines->sum('m2');
        $subtotal = round($subtotal, 2);

        $orderLineHeeftOversize = false;
        $oversizeThreshold = Surcharges::where('rule', 'order')->value('number');

        foreach ($lines as $line) {
            if (
                $oversizeThreshold &&
                (float) $line->fillTotaleLengte > (float) $oversizeThreshold
            ) {
                $orderLineHeeftOversize = true;
                break;
            }
        }

        $surchargeRows = [];
        $surchargesTotal = 0;

        foreach (Surcharges::all() as $surcharge) {
            $amount = 0;
            $qty = 0;

            if ($surcharge->rule === 'zaaglengte' && $zaaglengtes > 0) {
                $qty = $zaaglengtes;
                $amount = round(
                    $qty * round((float) $surcharge->price, 2),
                    2
                );
            }

            if ($surcharge->rule === 'Layback' && $laybacks > 0) {
                $qty = $laybacks;
                $amount = round(
                    $qty * round((float) $surcharge->price, 2),
                    2
                );
            }

            if ($surcharge->rule === 'Nokafschuining' && $nokafschuining > 0) {
                $qty = $nokafschuining;
                $amount = round(
                    $qty * round((float) $surcharge->price, 2),
                    2
                );
            }

            if ($surcharge->rule === 'Waterstop' && $waterstops > 0) {
                $qty = $waterstops;
                $amount = round(
                    $qty * round((float) $surcharge->price, 2),
                    2
                );
            }


            if ($surcharge->rule === 'Vrije ruimte' && $vrijeruimte > 0) {
                $qty = $vrijeruimte;
                $amount = round(
                    $qty * round((float) $surcharge->price, 2),
                    2
                );
            }

            if (
                $surcharge->rule === 'vierkantemeter' &&
                (float) $totalM2 < (float) $surcharge->number
            ) {
                $qty = 1;
                $amount = (float) $surcharge->price;
            }

            if ($surcharge->rule === 'order' && $orderLineHeeftOversize) {
                $qty = 1;
                $amount = (float) $surcharge->price;
            }

            if ($amount > 0) {
                $surchargeRows[] = [
                    'name' => $surcharge->name,
                    'rule' => $surcharge->rule,
                    'qty' => $qty,
                    'unit_price' => (float) $surcharge->price,
                    'total' => $amount,
                ];

                $surchargesTotal += $amount;
            }
        }

        $rulePrice = $this->getRulePrice($document);

        $vatBase = $subtotal + $surchargesTotal + $rulePrice;
        $vat = round($vatBase * 0.21, 2);

        $grandTotal = round(
            $vatBase + $vat,
            2
        );

        return [
            'line_totals' => $lineTotals,
            'surcharge_rows' => $surchargeRows,
            'subtotal' => $subtotal,
            'surcharges_total' => $surchargesTotal,
            'total_m2' => $totalM2,
            'vat' => $vat,
            'waterstops' => $waterstops,
            'rule_price' => $rulePrice,
            'grand_total' => $grandTotal,
            'has_surcharges' => count($surchargeRows) > 0,

            'zaaglengtes' => $zaaglengtes,
            'laybacks' => $laybacks,
            'nokafschuining' => $nokafschuining,
            'vrijeruimte' => $vrijeruimte,
            'order_line_heeft_oversize' => $orderLineHeeftOversize,
        ];
    }

    public function updateDocumentPricing($document): void
    {
        $document->loadMissing(['user']);

        if ($document instanceof Order) {
            $document->loadMissing(['orderRules']);
        }


        $company = Company::find($document->user->bedrijf_id);
        $lines = $this->getLines($document);
        $panelType = $this->getPanelType($document);

        foreach ($lines as $line) {
            $m2Price = $this->calculateM2Price($document, $company, $panelType);

            if ($m2Price > 0) {
                $line->price_per_m2 = $m2Price;
                $line->save();
            }
        }

        $pricing = $this->calculate($document, $lines, $company);

        $this->storeSurcharges($document, $pricing['surcharge_rows']);

        $document->subtotal = $pricing['subtotal'];
        $document->surcharges_total = $pricing['surcharges_total'];
        $document->vat_total = $pricing['vat'];
        $document->grand_total = $pricing['grand_total'];
        $document->prices_updated_at = now();
        $document->save();
    }

    // Regels die nog geen prijs hebben (later toegevoegd) krijgen de huidige prijs van het bedrijf.
    // Regels met een prijs blijven ongemoeid.
    public function fillMissingLinePrices($document): void
    {
        $document->loadMissing(['user']);

        $price = null;

        foreach ($this->getLines($document) as $line) {
            if ((float) $line->price_per_m2 > 0) {
                continue;
            }

            $price ??= $this->calculateM2Price(
                $document,
                Company::find($document->user->bedrijf_id),
                $this->getPanelType($document)
            );

            if ($price > 0) {
                $line->price_per_m2 = $price;
                $line->save();
            }
        }
    }

    // Na het wijzigen van regels met behoud van de prijs per m²: toeslagen opnieuw tellen.
    // Een toeslag die al op het document stond houdt zijn oude tarief.
    public function updateTotalsKeepingPrices($document): void
    {
        $pricing = $this->calculate($document);
        $old = $document->surcharges()->get()->keyBy('rule');

        $rows = array_map(function (array $row) use ($old) {
            if ($existing = $old->get($row['rule'])) {
                $row['unit_price'] = (float) $existing->unit_price;
                $row['total'] = round($row['qty'] * $row['unit_price'], 2);
            }

            return $row;
        }, $pricing['surcharge_rows']);

        $this->storeSurcharges($document, $rows);

        $surchargesTotal = round(array_sum(array_column($rows, 'total')), 2);
        $vatBase = $pricing['subtotal'] + $surchargesTotal + $pricing['rule_price'];

        $document->subtotal = $pricing['subtotal'];
        $document->surcharges_total = $surchargesTotal;
        $document->vat_total = round($vatBase * 0.21, 2);
        $document->grand_total = round($vatBase + $document->vat_total, 2);
        $document->save();
    }

    private function storeSurcharges($document, array $surchargeRows): void
    {
        if ($document instanceof Offerte) {
            OfferteSurcharge::where('offerte_id', $document->id)->delete();

            foreach ($surchargeRows as $row) {
                OfferteSurcharge::create([
                    'offerte_id' => $document->id,
                    'name' => $row['name'] ?? null,
                    'rule' => $row['rule'] ?? null,
                    'qty' => $row['qty'] ?? 1,
                    'unit_price' => $row['unit_price'] ?? 0,
                    'total' => $row['total'] ?? 0,
                ]);
            }

            return;
        }

        if ($document instanceof Order) {
            OrderSurcharge::where('order_id', $document->id)->delete();

            foreach ($surchargeRows as $row) {
                OrderSurcharge::create([
                    'order_id' => $document->id,
                    'name' => $row['name'] ?? null,
                    'rule' => $row['rule'] ?? null,
                    'qty' => $row['qty'] ?? 1,
                    'unit_price' => $row['unit_price'] ?? 0,
                    'total' => $row['total'] ?? 0,
                ]);
            }
        }
    }

    private function getLines($document)
    {
        if ($document instanceof Offerte) {
            return $document->offerteLines()
                ->with('waterstops')
                ->get();
        }

        if ($document instanceof Order) {
            return $document->orderLines()
                ->with('waterstops')
                ->get();
        }

        return collect();
    }

    private function getRulePrice($document): float
    {

        if ($document instanceof Order) {
            $document->loadMissing(['orderRules']);

            return (float) $document->orderRules->sum('price');
        }

        return 0;
    }

    private function getPanelType($document)
    {
        return PanelType::where('name', $document->kerndikte)->first();
    }

    private function calculateM2Price($document, $company, $panelType): float
    {
        if (!$company || !$panelType) {
            return 0;
        }

        if ($company->is_reseller) {
            $priceRule = PriceRules::forLook($panelType->id, $document->rietkleur, $company->id);

            $discount = 0;
        } else {
            $priceRule = PriceRules::forLook($panelType->id, $document->rietkleur);

            $discount = $priceRule
                ? (float) $priceRule->price / 100 * (float) $company->discount
                : 0;
        }

        if (!$priceRule) {
            return 0;
        }

        $base = (float) $priceRule->price - (float) $discount;
        $marge = $base / 100 * (float) ($document->marge ?? 0);
        $disc = $base / 100 * (float) ($document->discount ?? 0);

        return round(
            $company->is_reseller
                ? $base - $disc
                : (((float) ($document->marge ?? 0)) !== 0.0 ? $base + $marge : $base),
            2
        );
    }
}
