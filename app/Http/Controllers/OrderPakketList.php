<?php

namespace App\Http\Controllers;

use App\Models\OrderLines;
use App\Models\Order;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use function Webmozart\Assert\Tests\StaticAnalysis\integer;

class OrderPakketList extends Controller
{
    public function generatePdf($order_id)
    {
        $order = Order::with([
            'orderLines.waterstops',
            'orderRules',
        ])
            ->where('order_id', $order_id)
            ->firstOrFail();
        $pakketten = self::buildPakketten($order);

        // -----------------------------
        // PDF genereren en tonen in browser
        // -----------------------------
        $pdf = PDF::loadView('pdf.pakketlijst', [
            'order' => $order,
            'pakketten' => $pakketten
        ]);

        $filename = 'pakketlijst-' . $order_id . '.pdf';

        return $pdf->stream($filename); // opent direct in nieuw tabblad
    }

    // Ook gebruikt door de zip-download in de planning (OrderPdfService)
    public static function buildPakketten(Order $order): array
    {
        $orderlines = $order->orderLines;

        $dikte = intval(str_replace( 'mm', '', $order->kerndikte)) + 30;

        $maxDikte = 1220;

        if ($orderlines->isEmpty()) {
            return [];
        }

        // -----------------------------
        // Pakketlogica (zoals eerder)
        // -----------------------------
        $groepen = [];
        foreach ($orderlines as $line) {
            $groepen[$line->fillTotaleLengte][] = $line;
        }
        krsort($groepen);

        $pakketten = [];
        $leftovers = [];

        foreach ($groepen as $lengte => $lines) {

            $items = [];

            foreach ($lines as $l) {

                for ($i = 0; $i < $l->aantal; $i++) {

                    $items[] = [
                        'orderLine' => $l,
                        'dikte' => $dikte,
                    ];

                }
            }

            $diktePerItem = $items[0]['dikte'];
            $perPakket = intdiv($maxDikte, $diktePerItem);

            if (count($items) > $perPakket) {
                // Past de lengte niet in één pakket, verdeel dan gelijkmatig over
                // het minimale aantal pakketten (18 stuks = 9 + 9 i.p.v. 13 + 5).
                // Gelijke pakketten stapelen beter op de trailer.
                $aantalPakketten = (int) ceil(count($items) / $perPakket);
                $basis = intdiv(count($items), $aantalPakketten);
                $extra = count($items) % $aantalPakketten;

                for ($i = 0; $i < $aantalPakketten; $i++) {
                    $pakket = array_splice($items, 0, $basis + ($i < $extra ? 1 : 0));

                    usort($pakket, function ($a, $b) {
                        return $b['orderLine']->fillTotaleLengte <=> $a['orderLine']->fillTotaleLengte;
                    });

                    $pakketten[] = $pakket;
                }
            } elseif (count($items) === $perPakket) {
                // Precies één vol pakket
                $pakketten[] = $items;
                $items = [];
            }

            if (count($items)) {
                $leftovers = array_merge($leftovers, $items);
            }
        }

        usort($leftovers, function ($a, $b) {
            return $b['orderLine']->fillTotaleLengte <=> $a['orderLine']->fillTotaleLengte;
        });
        $current = [];
        $currentDikte = 0;
        foreach ($leftovers as $item) {
            if ($currentDikte + $item['dikte'] > $maxDikte) {
                usort($current, function ($a, $b) {
                    return $b['orderLine']->fillTotaleLengte <=> $a['orderLine']->fillTotaleLengte;
                });
                $pakketten[] = $current;
                $current = [];
                $currentDikte = 0;
            }
            $current[] = $item;
            $currentDikte += $item['dikte'];
        }
        if (!empty($current)) {

            usort($current, function ($a, $b) {
                return $b['orderLine']->fillTotaleLengte <=> $a['orderLine']->fillTotaleLengte;
            });

            $pakketten[] = $current;
        }

        return $pakketten;
    }
}
