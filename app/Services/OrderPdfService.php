<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderLines;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderPdfService
{
    /**
     * Genereer PDF voor een order
     * @param Order $order
     * @param string $type 'order', 'pakketlijst', 'fabriekslijst'
     * @return string output PDF content
     */
    public static function generatePdf(Order $order, string $type = 'order'): string
    {
        switch ($type) {
            case 'pakketlijst':
                $view = 'pdf.pakketlijst';
                $data = [
                    'order' => $order,
                    'pakketten' => \App\Http\Controllers\OrderPakketList::buildPakketten($order)
                ];
                break;

            case 'fabriekslijst':
                $view = 'pdf.fabriekslijst';
                $data = [
                    'order' => $order,
                    'orderLines' => $order->orderLines
                ];
                break;

            case 'order':
            default:
                $view = 'pdf.order';
                $orderLines = OrderLines::where('order_id', $order->id)->get();
                $data = [
                    'order' => $order,
                    'orderLines' => $orderLines,
                    'showNokafschuining' => $orderLines->where('nokafschuining', '>', 0)->count() > 0,
                    'showVrijeRuimte' => $orderLines->where('vrije_ruimte_2', '>', 0)->count() > 0,
                    'showLb' => $orderLines->where('lb', '>', 0)->count() > 0,
                    'showCb' => $orderLines->where('fillCb', '>', 0)->count() > 0,
                    'showWaterstop' => $order->orderLines->contains(fn ($line) => $line->waterstops->isNotEmpty() || $line->waterstop_type),
                    'company' => $order->company,
                    'kerndikte' => $order->kerndikte,
                ];
                break;
        }

        $pdf = Pdf::loadView($view, $data);
        return $pdf->output();
    }
}
