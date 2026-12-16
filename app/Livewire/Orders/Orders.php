<?php

namespace App\Livewire\Orders;

use App\Mail\sendOrder;
use App\Mail\sendOrderList;
use App\Models\Company;
use App\Models\Offerte;
use App\Models\Order;
use App\Models\OrderLines;
use App\Models\Supliers;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use function Spatie\LaravelPdf\Support\pdf;

class Orders extends Component
{
    public $orders;
    public $editOrderId;

    public array $pakketten = [];

    // Order-ID's die de eerste order van een bedrijf zijn (alleen gevuld voor admins)
    public array $firstOrderIds = [];


    public function change() {
        dd('updated');
    }
    public function mount()
    {
        if(Auth::user()->is_admin) {
            $this->orders = Order::get();

            // Eerste order per bedrijf; gebruikers zonder gekoppeld bedrijf (bedrijf_id 0) tellen niet mee
            // "Eerste" = vroegst geplaatst (created_at), bij gelijke tijd de laagste id
            // Alleen bedrijven die nog nooit een bevestigde order hebben gehad
            $confirmedCompanyIds = Order::join('users', 'users.id', '=', 'orders.user_id')
                ->where('orders.status', 'Bevestigd')
                ->pluck('users.bedrijf_id')
                ->unique()
                ->all();

            $this->firstOrderIds = Order::join('users', 'users.id', '=', 'orders.user_id')
                ->where('users.bedrijf_id', '>', 0)
                ->whereNotIn('users.bedrijf_id', $confirmedCompanyIds)
                ->orderBy('orders.created_at')
                ->orderBy('orders.id')
                ->get(['orders.id', 'users.bedrijf_id as company_id'])
                ->unique('company_id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }
        else if(Auth::user()->companys->is_reseller) {
            $this->orders = Order::whereHas('user', function ($query) {
                $query->where('bedrijf_id', Auth::user()->bedrijf_id);
            })->get();
        } else {
            $this->orders  = Order::where('user_id', Auth::user()->id)->get();
        }

        if(Auth::user()->is_admin || !Auth::user()->is_architect) {
            return view('livewire.orders.orders');
        } else {
            session()->flash('error','U heeft geen rechten voor deze pagina');
            return $this->redirect('/dashboard', navigate: true);
        }
    }

    public function newOrder() {
        if(Auth::user()->bedrijf_id == 0) {
            session()->flash('error','Uw account is niet gekoppeld aan een bedrijf. Neem contact met Rietpanel® op om dit probleem te verhelpen.');
            return $this->redirect('/orders', navigate: true);
        }else {
            return $this->redirect('/orders/create', navigate: true);
        }
    }

    public function download() {
        return pdf('pdf.order', [
            'invoiceNumber' => '1234',
            'customerName' => 'Grumpy Cat',
        ]);
    }

    public function confirmOrder($id)
    {
        if(Auth::user()->is_admin && Order::where('id', $id)->value('status') === 'Gepland & niet bevestigd') {
            return $this->redirect('/orders/confirm/' . $id, navigate: true);
        }
        else {
            return $this->redirect('/orders', navigate: true);
        }
    }

    public function removeOrder($id)
    {
        if(Auth::user()->is_admin) {
            return $this->redirect('/orders/remove/' . $id, navigate: true);
        }
        else {
            return $this->redirect('/orders', navigate: true);
        }
    }



    public function changeOrder($id)
    {
        return $this->redirect('/orders/edit/' . $id, navigate: true);
    }


    public function generatePdf($order_id)
    {
        abort_unless(\App\Support\DocumentAccess::isStaff(Auth::user()), 403);

        // Haal orderlines
        $order = Order::where('id', $order_id)->first();
        $orderlines = OrderLines::where('order_id', $order_id)->get()->toArray();
        $maxDikte = 1350;

        if (empty($orderlines)) {
            session()->flash('error', 'Geen orderlines gevonden voor deze order.');
            return;
        }

        // -----------------------------
        // Pakketlogica
        // -----------------------------
        $groepen = [];
        foreach ($orderlines as $line) {
            $groepen[$line['fillTotaleLengte']][] = $line;
        }
        krsort($groepen);

        $pakketten = [];
        $leftovers = [];

        foreach ($groepen as $lengte => $lines) {
            $items = [];
            foreach ($lines as $l) {
                for ($i = 0; $i < $l['aantal']; $i++) {
                    $items[] = [
                        'id' => $l['id'],
                        'dikte' => 90,
                        'lengte' => $lengte,
                    ];
                }
            }

            $diktePerItem = $items[0]['dikte'];
            $perPakket = intdiv($maxDikte, $diktePerItem);
            $vollPakketten = intdiv(count($items), $perPakket);

            for ($i = 0; $i < $vollPakketten; $i++) {
                $pakket = array_splice($items, 0, $perPakket);
                usort($pakket, fn($a, $b) => $b['lengte'] <=> $a['lengte']);
                $pakketten[] = $pakket;
            }

            if (count($items) > 0) {
                $leftovers = array_merge($leftovers, $items);
            }
        }

        // Leftovers mixen
        usort($leftovers, fn($a, $b) => $b['lengte'] <=> $a['lengte']);
        $current = [];
        $currentDikte = 0;
        foreach ($leftovers as $item) {
            if ($currentDikte + $item['dikte'] > $maxDikte) {
                usort($current, fn($a, $b) => $b['lengte'] <=> $a['lengte']);
                $pakketten[] = $current;
                $current = [];
                $currentDikte = 0;
            }
            $current[] = $item;
            $currentDikte += $item['dikte'];
        }
        if (!empty($current)) {
            usort($current, fn($a, $b) => $b['lengte'] <=> $a['lengte']);
            $pakketten[] = $current;
        }

        // -----------------------------
        // PDF genereren
        // -----------------------------
        $pdf = PDF::loadView('pdf.pakketlijst', [
            'order_id' => $order_id,
            'order' => $order,
            'pakketten' => $pakketten
        ]);

        $filename = 'pakketlijst-' . $order_id . '.pdf';

        return response()->streamDownload(function() use ($pdf) {
            echo $pdf->output();
        }, $filename);
    }

}
