<?php

namespace App\Livewire\Orders;

use App\Mail\sendOrderConfirmed;
use App\Mail\sendOrderConfirmedByRietpanel;
use App\Mail\sendOrderList;
use App\Mail\sendOrderListConfirmation;
use App\Models\Order;
use App\Models\OrderLineWaterstop;
use App\Models\OrderRules;
use App\Services\PricingServices;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class EditOrders extends Component
{
    use \App\Livewire\Concerns\AdminOnly;

    public $orderId;
    public $order;

    public $priceRules = [
        [
            'rule' => '',
            'price' => '',
            'show_orderlist' => false,
        ],
    ];

    public $currentModal = 'first';
    public $delivery_date;

    public $existing_purchage_order_email;
    public $existing_purchage_order_suplier;
    public $new_purchage_order_email;

    public $rietpanel_comment;

    // Vergelijking tussen de prijs van de order en de prijs volgens de huidige prijsregels/toeslagen
    public ?array $priceComparison = null;

    // 'old' = prijs van de order behouden, 'new' = huidige prijzen gebruiken
    public $priceChoice = null;

    public function mount($id)
    {
        if (! Auth::user()->is_admin) {
            session()->flash('error', 'U heeft geen rechten voor deze pagina');
            return $this->redirect('/dashboard', navigate: true);
        }

        $this->orderId = $id;

        $this->order = Order::with([
            'Suplier',
            'orderLines.waterstops'
        ])->findOrFail($this->orderId);

        if ($this->order->status !== 'Gepland & niet bevestigd') {
            session()->flash('error', 'Deze order kan pas bevestigd worden nadat hij is ingepland.');
            return $this->redirect('/orders', navigate: true);
        }

        $this->existing_purchage_order_email = $this->order->Suplier->suplier_email;
        $this->existing_purchage_order_suplier = $this->order->Suplier->suplier_name;
        $this->new_purchage_order_email = $this->order->Suplier->suplier_email;
        $this->priceComparison = $this->comparePrices();
    }

    /**
     * Rekent de order proef na met de huidige prijzen. Er wordt niets opgeslagen.
     */
    protected function comparePrices(): array
    {
        $load = fn () => Order::with(['user', 'orderLines.waterstops', 'orderRules', 'surcharges'])
            ->findOrFail($this->order->id);

        $order = $load();

        // Zonder opgeslagen prijs valt er niets te behouden: dan altijd berekenen
        $canKeep = $order->orderLines->isNotEmpty()
            && $order->orderLines->every(fn ($line) => (float) $line->price_per_m2 > 0);

        $summary = function (Order $order) {
            $excl = (float) $order->subtotal + (float) $order->surcharges_total + (float) $order->orderRules->sum('price');

            return [
                'subtotal' => round((float) $order->subtotal, 2),
                'surcharges' => round((float) $order->surcharges_total, 2),
                'total' => round($excl * 1.21, 2),
            ];
        };

        $old = $summary($order);

        DB::beginTransaction();

        try {
            app(PricingServices::class)->updateDocumentPricing($order);
            $new = $summary($load());
        } finally {
            DB::rollBack();
        }

        return [
            'can_keep' => $canKeep,
            'differs' => $canKeep
                && (abs($old['subtotal'] - $new['subtotal']) > 0.01 || abs($old['surcharges'] - $new['surcharges']) > 0.01),
            'old' => $old,
            'new' => $new,
        ];
    }

    protected function priceChoiceMissing(): bool
    {
        if (($this->priceComparison['differs'] ?? false) && ! in_array($this->priceChoice, ['old', 'new'], true)) {
            $this->currentModal = 'first';
            $this->addError('priceChoice', 'De prijzen zijn gewijzigd. Kies met welke prijs je de order bevestigt.');

            return true;
        }

        return false;
    }

    public function render()
    {
        return view('livewire.orders.editOrder');
    }

    public function rules()
    {
        return [
            'priceRules.*.rule' => 'required_with:priceRules.*.price',
            'priceRules.*.price' => 'required_with:priceRules.*.rule|nullable|numeric',
            'delivery_date' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'priceRules.*.rule.required_with' => 'De regel is verplicht als je een prijs invult.',
            'priceRules.*.price.required_with' => 'De prijs is verplicht als je een regel invult.',
            'priceRules.*.price.numeric' => 'De prijs mag alleen een nummer zijn.',
            'delivery_date.required' => 'Selecteer een leverdatum.',
        ];
    }

    public function addPriceRule()
    {
        $this->priceRules[] = [
            'rule' => '',
            'price' => '',
            'show_orderlist' => false,
        ];
    }

    public function removePriceRule($index)
    {
        unset($this->priceRules[$index]);
        $this->priceRules = array_values($this->priceRules);
    }

    public function NextModal($id)
    {
        $this->validate();

        if ($this->priceChoiceMissing()) {
            return;
        }

        $this->currentModal = 'next';
    }

    public function cancelNextModal()
    {
        $this->currentModal = 'first';
    }

    public function closeModal()
    {
        $this->currentModal = null;
    }

    public function updateOrder($id)
    {
        // Opnieuw vergelijken: er kan een prijs gewijzigd zijn terwijl dit scherm open stond
        $this->priceComparison = $this->comparePrices();

        if ($this->priceChoiceMissing()) {
            return;
        }

        $recalculate = ! $this->priceComparison['can_keep']
            || ($this->priceComparison['differs'] && $this->priceChoice === 'new');

        $claimed = false;

        DB::transaction(function () use (&$claimed, $recalculate) {
            // Alleen de eerste aanroep mag doorgaan; dubbele klikken/verzoeken vallen hier af
            // (voorkomt dat alle mails en prijsregels meerdere keren verstuurd/aangemaakt worden).
            $claimed = Order::where('id', $this->order->id)
                ->where('status', 'Gepland & niet bevestigd')
                ->update(['status' => 'Bevestigd']) > 0;

            if (! $claimed) {
                return;
            }

            foreach ($this->priceRules as $priceRule) {
                $rule = trim($priceRule['rule'] ?? '');
                $price = $priceRule['price'] ?? null;

                if ($rule !== '' || $price !== null && $price !== '') {
                    OrderRules::create([
                        'order_id' => $this->order->id,
                        'rule' => $rule,
                        'price' => $price,
                        'show_orderlist' => $priceRule['show_orderlist'] ?? false,
                    ]);
                }
            }

            $this->order->status = 'Bevestigd';
            $this->order->rietpanel_comment = $this->rietpanel_comment;
            $this->order->delivery_date = $this->delivery_date;
            $this->order->order_ordered = now();
            $this->order->save();

            $freshOrder = Order::with([
                'user',
                'orderLines.waterstops',
                'orderRules',
                'surcharges',
            ])->findOrFail($this->order->id);


// bestaande waterstop toeslagen opnieuw opbouwen
            // waterstops behouden en opnieuw laden voor pricing
            foreach ($freshOrder->orderLines as $orderLine) {

                $orderLine->load('waterstops');

            }


            $freshOrder->refresh();

            if ($recalculate) {
                app(PricingServices::class)->updateDocumentPricing($freshOrder);
            } else {
                // Prijzen en toeslagen blijven staan, alleen de prijsregels van het bevestigen tellen erbij op
                $freshOrder->load('orderRules');

                $excl = (float) $freshOrder->subtotal + (float) $freshOrder->surcharges_total + (float) $freshOrder->orderRules->sum('price');
                $freshOrder->vat_total = round($excl * 0.21, 2);
                $freshOrder->grand_total = round($excl + $freshOrder->vat_total, 2);
                $freshOrder->save();
            }
        });

        if (! $claimed) {
            return $this->redirect('/orders');
        }

        $order = Order::with([
            'Suplier',
            'orderRules',
            'user',
            'orderLines.waterstops',
            'surcharges',
        ])->findOrFail($this->order->id);

        $orderLines = $order->orderLines;
        $showWaterstop = $orderLines->contains(fn ($line) => $line->waterstops->count() > 0);

        $showNokafschuining = $orderLines->where('nokafschuining', '>', 0)->count() > 0;
        $showVrijeRuimte = $orderLines->where('vrije_ruimte_2', '>', 0)->count() > 0;
        $showCb = $orderLines->where('fillCb', '>', 0)->count() > 0;
        $showLb = $orderLines->where('lb', '>', 0)->count() > 0;

        \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.orderlijst', [
            'order' => $order,
            'leverancier' => $order->Suplier,
        ])->save(public_path('/storage/orderlijst/order-' . $order->order_id . '.pdf'));

        \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.order', [
            'order' => $order,
            'orderLines' => $orderLines,
            'showNokafschuining' => $showNokafschuining,
            'showLb' => $showLb,
            'showCb' => $showCb,
            'showWaterstop' => $showWaterstop,
            'showVrijeRuimte' => $showVrijeRuimte,
        ])->save(public_path('/storage/orders/order-' . $order->order_id . '.pdf'));

        try {
            Mail::to(strtolower($this->new_purchage_order_email))
                ->send(new sendOrderList($order));
        } catch (\Exception $e) {
            return redirect('/orders')->with('error', 'Er is een fout opgetreden bij het versturen van de e-mail naar de leverancier. ' . $e->getMessage());
        }

        try {
            Mail::to(['inkoop@rietpanel.nl'])
                ->send(new sendOrderListConfirmation($order, $this->new_purchage_order_email));

            Mail::to(['orders@rietpanel.nl'])
                ->send(new sendOrderConfirmedByRietpanel($order));
        } catch (\Exception $e) {
            return redirect('/orders')->with('error', 'Er is een fout opgetreden bij het versturen van de e-mail naar de administratie. ' . $e->getMessage());
        }

        try {
            Mail::to($order->user->email)
                ->send(new sendOrderConfirmed($order));
        } catch (\Exception $e) {
            return redirect('/orders')->with('error', 'Er is een fout opgetreden bij het versturen van de e-mail naar de klant. ' . $e->getMessage());
        }

        session()->flash(
            'success',
            'De order #' . $order->order_id . ' is bevestigd. Er is een email verstuurd met een bevestiging naar ' . $order->user->email . '. De inkooporder is verstuurd naar inkoop@rietpanel.nl'
        );

        return $this->redirect('/orders');
    }

    public function cancelUpdateOrder()
    {
        return $this->redirect('/orders', navigate: true);
    }
}
