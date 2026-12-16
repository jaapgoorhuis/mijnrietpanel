<?php

namespace App\Livewire\Offertes;

use AllowDynamicProperties;
use App\Livewire\Concerns\HasPanelOptionValidation;
use App\Mail\sendOfferte;
use App\Mail\sendOrder;
use App\Models\Application;
use App\Models\Company;
use App\Models\Offerte;
use App\Models\OfferteLines;
use App\Models\OfferteLineWaterstop;
use App\Models\Order;
use App\Models\OrderLines;
use App\Models\OrderLineWaterstop;
use App\Models\OrderRules;
use App\Models\OrderTemplate;
use App\Models\PanelBrand;
use App\Models\PanelLook;
use App\Models\PanelType;
use App\Models\PriceRules;
use App\Models\Supliers;
use App\Models\User;
use App\Rules\ZeroOrMinFifty;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\On;
use Livewire\Component;
use Barryvdh\DomPDF\Facade\Pdf;

#[AllowDynamicProperties] class ChangeOfferte extends Component
{

    use \App\Livewire\Concerns\ServerSidePricing;
    use HasPanelOptionValidation;

    public bool $isSaving = false;
    public $klant_naam;
    public $referentie;
    public $aflever_straat;
    public $aflever_postcode;
    public $aflever_plaats;
    public $aflever_land;

    public $intaker;

    public $rietkleur = 'Old look';
    public $toepassing = 'Dak';
    public $merk_paneel;
    public $aantal = [];
    public $kerndikte;

    public $project_naam;

    #[\Livewire\Attributes\Locked]
    public $m2 = [];

    public $fillTotaleLengte = ['0'];
    public $fillCb = ['0'];
    public $fillLb = ['0'];

    public $lb = [];
    public $cb = [];
    public $totaleLengte = [];

    public $panelBrands;
    public $panelTypes;
    public $panelApplications;
    public $panelLooks;
    #[\Livewire\Attributes\Locked]
    public $discount = 0;


    public $brands = [];

    public array $waterstopEnabled = [];
    public $offerteLines = [];
    public $wandSupliers;
    public $dakSupliers;

    public $werkendeBreedte;
    public $offerteLineValues = [];
    public $company;
    public $companyDiscount;
    public $priceRule;
    public $offerte;

    #[\Livewire\Attributes\Locked]
    public $marge;
    #[\Livewire\Attributes\Locked]
    public $offerte_id;
    #[\Livewire\Attributes\Locked]
    public $creator_user_id;
    public $creator_user;
    public $exsistingOfferteLines;
    public $saved = FALSE;
    public $priceRulePrice;
    public $requested_delivery_date;
    public $comment;

    public $selectedPanelOption =[];
    public $panelValues =[];
    public $vrijeruimtePrice;
    public $laybackPrice;
    public $nokafschuiningPrice;
    public $deletedOrderLines = [];
    public $panelImages = [];
    public bool $showPriceUpdateModal = false;
    public $waterstopPrice;
    protected $listeners = [
        'panel-renders-finished' => 'finishUpdate'
    ];

    public $priceUpdateMessage = '';
    public function mount($id) {
        if(Auth::user()->bedrijf_id == 0) {
            session()->flash('error', 'Uw account is niet gekoppeld aan een bedrijf. Hierdoor kunt u geen offertes plaatsen. Neem contact met Rietpanel® op om dit probleem te verhelpen.');
            return $this->redirect('/offertes', navigate: true);
        }
        $this->offerte_id = $id;
        $offerte = Offerte::findOrFail($id);
        \App\Support\DocumentAccess::authorize($offerte);

        // Alleen prijsregels van de look van dit document tellen mee voor de melding
        $latestPriceRule = \App\Models\PriceRules::where('look', $offerte->rietkleur ?: 'Old look')
            ->latest('updated_at')
            ->first();
        $latestSurcharge = \App\Models\Surcharges::latest('updated_at')->first();

        $latestPricingUpdate = collect([
            optional($latestPriceRule)->updated_at,
            optional($latestSurcharge)->updated_at,
        ])->filter()->max();

        if (
            !$offerte->prices_updated_at ||
            ($latestPricingUpdate && $offerte->prices_updated_at < $latestPricingUpdate)
        ) {


            $this->showPriceUpdateModal = true;



            $this->priceUpdateMessage = __('messages.price_update_warning_quotation', [
                'date' => $latestPricingUpdate->format('d-m-Y H:i'),
            ]);
        }

        $this->wandSupliers = Supliers::where('toepassing_wand', 1)->get();
        $this->dakSupliers = Supliers::where('toepassing_dak', 1)->get();
        $this->panelTypes = PanelType::whereIn('id', PriceRules::pluck('panel_type'))->get();
        $this->offerte = Offerte::where('id', $id)->first();
        $this->creator_user_id = $this->offerte->user_id;

        $this->creator_user = User::where('id', $this->creator_user_id)->first();

        $this->company = Company::where('id', $this->creator_user->bedrijf_id)->first();
        $this->companyDiscount = $this->company->discount;

        $this->exsistingOfferteLines = OfferteLines::where('offerte_id', $id)->get();

        $this->werkendeBreedte = $this->dakSupliers->first()->werkende_breedte;
        $this->brands = $this->dakSupliers;


        $this->klant_naam = $this->offerte->klantnaam;
        $this->referentie = $this->offerte->referentie;
        $this->aflever_straat = $this->offerte->aflever_straat;
        $this->aflever_postcode = $this->offerte->aflever_postcode;
        $this->aflever_land = $this->offerte->aflever_land;
        $this->aflever_plaats = $this->offerte->aflever_plaats;
        $this->intaker = $this->offerte->intaker;
        $this->rietkleur = $this->offerte->rietkleur;
        $this->toepassing = $this->offerte->toepassing;
        $this->merk_paneel = $this->offerte->merk_paneel;
        $this->kerndikte = $this->offerte->kerndikte;
        $this->discount = $this->offerte->discount;
        $this->project_naam = $this->offerte->project_naam;
        $this->marge = $this->offerte->marge;
        $this->comment = $this->offerte->comment;

        $this->priceRule = PanelType::where('name', $this->kerndikte)->first();
        $lookRule = $this->priceRule ? PriceRules::forLook($this->priceRule->id, $this->rietkleur) : null;
        if($lookRule) {
            $this->priceRulePrice = $lookRule->price;
        } else {
            $this->priceRulePrice = 0;
            $this->kerndikte = '';
        }



        $this->requested_delivery_date = $this->offerte->requested_delivery_date;

        foreach ($this->exsistingOfferteLines as $key => $exsistingOfferteLine) {
            $this->offerteLines[] = $key;
            $this->fillCb[$key] = $exsistingOfferteLine->fillCb;
            $this->fillTotaleLengte[$key] = $exsistingOfferteLine->fillTotaleLengte;
            $this->aantal[$key] = $exsistingOfferteLine->aantal;
            $this->m2[$key] = $exsistingOfferteLine->m2;
            $this->cb[$key] = $exsistingOfferteLine->fillCb;
            $this->totaleLengte[$key] = $exsistingOfferteLine->fillTotaleLengte;

            $waterstops = $exsistingOfferteLine->waterstops
                ->map(fn ($ws) => [
                    'type' => (string) $ws->type,
                    'vertical' => $ws->vertical,
                    'horizontal' => $ws->horizontal,
                ])
                ->values()
                ->toArray();

            $this->panelValues[$key] = [
                1 => $exsistingOfferteLine->lb ?? 0,
                2 => $exsistingOfferteLine->fillCb ?? 0,
                3 => $exsistingOfferteLine->nokafschuining ?? 0,
                '4_1' => $exsistingOfferteLine->vrije_ruimte_1 ?? 0,
                '4_2' => $exsistingOfferteLine->vrije_ruimte_2 ?? 0,
                'waterstops' => $waterstops,
            ];

            $this->waterstopEnabled[$key] = count($waterstops) > 0;

            $this->selectedPanelOption[$key] = [];

            if ($exsistingOfferteLine->lb > 0) $this->selectedPanelOption[$key][] = 1;
            if ($exsistingOfferteLine->fillCb > 0) $this->selectedPanelOption[$key][] = 2;
            if ($exsistingOfferteLine->nokafschuining > 0) $this->selectedPanelOption[$key][] = 3;
            if ($exsistingOfferteLine->vrije_ruimte_1 > 0 || $exsistingOfferteLine->vrije_ruimte_2 > 0) $this->selectedPanelOption[$key][] = 4;

            if (empty($this->selectedPanelOption[$key])) {
                $this->panelImages[$key] = '/storage/images/rietpanel/paneel.png';
            } else {
                $options = $this->selectedPanelOption[$key];
                sort($options);
                $this->panelImages[$key] = "/storage/images/rietpanel/paneel-" . implode('-', $options) . ".png";
            }

            $this->normalizePanelOptions((int) $key);
        }

        if(Auth::user()->is_admin || !Auth::user()->is_architect) {
            return view('livewire.offertes.offertes');
        } else {
            session()->flash('error','U heeft geen rechten voor deze pagina');
            return $this->redirect('/dashboard', navigate: true);
        }
    }

    public function render()
    {
        $this->nokafschuiningPrice = \App\Models\Surcharges::where('rule', 'Nokafschuining')->first()->price;
        $this->laybackPrice = \App\Models\Surcharges::where('rule', 'Layback')->first()->price;
        $this->vrijeruimtePrice = \App\Models\Surcharges::where('rule', 'Vrije ruimte')->first()->price;
        $this->waterstopPrice = \App\Models\Surcharges::where('rule', 'Waterstop')->first()?->price ?? 0;

        return view('livewire.offertes.changeOfferte');
    }




    public function showLines() {
        dd($this->offerteLines);
    }

    // Prijs per m² volgt de gekozen look
    public function updatedRietkleur()
    {
        $this->updatePrice();
    }

    public function updatePrice() {
        $panelType = PanelType::where('name', $this->kerndikte)->first();
        $this->priceRule = $panelType ? PriceRules::forLook($panelType->id, $this->rietkleur) : null;
        $this->priceRulePrice = $this->priceRule?->price ?? 0;
        $this->kerndikte = $this->kerndikte;
    }


    public function updateCb($index) {

        $this->cb[$index] = $this->fillCb[$index];
        if($this->fillCb[$index] == '') {
            $this->cb[$index] = '0';
        }
    }
    public function updatePanelValues($index, $key)
    {
        if (! isset($this->panelValues[$index])) {
            $this->panelValues[$index] = [];
            if (isset($index)) {
                $this->normalizePanelOptions((int) $index);
            } elseif (isset($key)) {
                $this->normalizePanelOptions((int) $key);
            }
        }

        $this->normalizePanelOptions($index);
    }


    public function updateLb($index) {
        $this->lb[$index] = $this->fillLb[$index];
        if($this->fillLb[$index] == '') {
            $this->lb[$index] = '0';
        }
    }

    public function updateTotaleLengte($index)
    {
        $this->totaleLengte[$index] = $this->fillTotaleLengte[$index] ?: '0';
        $this->updateM2($index);
    }

    public function updateBrands() {
        if($this->toepassing == 'Wand') {
            $this->brands = $this->wandSupliers;
        }else if($this->toepassing == 'Dak') {
            $this->merk_paneel = $this->dakSupliers->first()->name;
            $this->brands = $this->dakSupliers;
        }
    }

    public function addOfferteLine() {
        $this->offerteLines[] = '';
        $this->waterstopEnabled[] = false;
        $this->fillCb[] = '0';
        $this->cb[] = '0';
        $this->m2[] = '0';
        $this->lb[] = '0';
        $this->fillLb[] = '0';
        $this->totaleLengte[] = '0';
        $this->fillTotaleLengte[] = '0';
        $this->aantal[] = '1';
        $this->panelValues[] = [
            1 => 20,
            2 => 20,
            3=> 15,
            '4_1' => 0,
            '4_2' => 0,
            'waterstops' => [],
        ];
        $this->panelImages[] = '/storage/images/rietpanel/paneel.png';
        $this->selectedPanelOption[] = [];
    }

    public function removeOfferteLine($index)
    {
        if (isset($this->exsistingOfferteLines[$index])) {
            $this->deletedOrderLines[] = $this->exsistingOfferteLines[$index]->id;
        }

        foreach ([
                     'offerteLines', 'totaleLengte', 'aantal', 'lb', 'cb', 'fillCb', 'fillLb',
                     'fillTotaleLengte', 'm2', 'panelValues', 'selectedPanelOption', 'panelImages', 'waterstopEnabled'
                 ] as $property) {
            unset($this->{$property}[$index]);
            $this->{$property} = array_values($this->{$property});
        }
    }

    public function toggleWaterstop($index)
    {
        $this->waterstopEnabled[$index] = !($this->waterstopEnabled[$index] ?? false);

        if (! isset($this->panelValues[$index]['waterstops'])) {
            $this->panelValues[$index]['waterstops'] = [];
        }

        if ($this->waterstopEnabled[$index] && count($this->panelValues[$index]['waterstops']) === 0) {
            $this->addWaterstop($index);
        }

        if (! $this->waterstopEnabled[$index]) {
            $this->panelValues[$index]['waterstops'] = [];
        }

        $this->normalizePanelOptions($index);
    }

    public function addWaterstop($elementIndex)
    {
        if (! isset($this->panelValues[$elementIndex]['waterstops'])) {
            $this->panelValues[$elementIndex]['waterstops'] = [];
        }

        $this->panelValues[$elementIndex]['waterstops'][] = [
            'type' => '',
            'vertical' => '',
            'horizontal' => 0,
        ];

        $this->waterstopEnabled[$elementIndex] = true;

        $this->normalizePanelOptions($elementIndex);
    }

    public function removeWaterstop($elementIndex, $waterstopIndex)
    {
        unset($this->panelValues[$elementIndex]['waterstops'][$waterstopIndex]);

        $this->panelValues[$elementIndex]['waterstops'] = array_values(
            $this->panelValues[$elementIndex]['waterstops'] ?? []
        );

        if (count($this->panelValues[$elementIndex]['waterstops']) === 0) {
            $this->waterstopEnabled[$elementIndex] = false;
        }

        $this->normalizePanelOptions($elementIndex);
    }

    public function rules()
    {
        $rules = [
            'klant_naam' => 'required',
            'referentie' => 'required',
            'project_naam' => 'required',
            'aflever_straat' => 'required',
            'aflever_postcode' => 'required',
            'aflever_plaats' => 'required',
            'aflever_land' => 'required',
            'intaker' => 'required',
            'kerndikte' => 'required',
            'fillTotaleLengte.*' => 'required|numeric|min:500|max:17000',
            'aantal.*' => 'required|numeric|min:1',
            'requested_delivery_date' => 'required',
        ];

        foreach ($this->selectedPanelOption as $index => $options) {
            if (in_array(1, $options)) {
                $rules["panelValues.$index.1"] = 'required|numeric';
            }

            if (in_array(2, $options)) {
                $rules["panelValues.$index.2"] = 'required|numeric';
            }

            if (in_array(3, $options)) {
                $rules["panelValues.$index.3"] = 'required|numeric|min:15|max:60';
            }

            if (in_array(4, $options)) {
                $rules["panelValues.$index.4_1"] = [
                    'required',
                    'numeric',
                    function ($attribute, $value, $fail) {
                        if ((int) $value !== 0 && (int) $value < 300) {
                            $fail(__('messages.Ruimte bovenkant tot vrije ruimte moet 0 of minimaal ') . 300 . ' ' . __('messages.mm'));
                        }
                    },
                ];

                $rules["panelValues.$index.4_2"] = [
                    'required',
                    'numeric',
                    'min:50',
                    function ($attribute, $value, $fail) use ($index) {
                        $totaal = $this->fillTotaleLengte[$index] ?? 0;
                        $ruimte1 = (int) ($this->panelValues[$index]['4_1'] ?? 0);
                        $ruimte2 = $value;

                        if (! $totaal) {
                            $fail(__('messages.Vul eerst de totale element lengte in voor dit element'));
                            return;
                        }

                        if ($ruimte1 !== 0 && $ruimte1 < 300) {
                            $fail(__('messages.Ruimte bovenkant tot vrije ruimte moet 0 of minimaal ') . 300 . ' ' . __('messages.mm'));
                            return;
                        }

                        $maxRuimte2 = $totaal - $ruimte1 - 300;

                        if ($maxRuimte2 < 0) {
                            $fail(__('messages.panelToShort'));
                            return;
                        }

                        if ($ruimte2 > $maxRuimte2) {
                            $fail(
                                __('messages.Vrije ruimte mag maximaal ') .
                                $maxRuimte2 .
                                __('messages.mm zijn op basis van totale lengte en ruimte bovenkant tot vrije ruimte')
                            );
                        }
                    },
                ];
            }
        }

        foreach ($this->offerteLines as $index => $line) {
            if (! ($this->waterstopEnabled[$index] ?? false)) {
                continue;
            }

            $waterstops = $this->panelValues[$index]['waterstops'] ?? [];

            foreach ($waterstops as $wsIndex => $waterstop) {
                $rules["panelValues.$index.waterstops.$wsIndex.type"] = 'required|in:960,840,730,500,300';

                $rules["panelValues.$index.waterstops.$wsIndex.vertical"] = [
                    'required',
                    'integer',
                    'min:300',
                    function ($attribute, $value, $fail) use ($index) {
                        $totaal = (int) ($this->fillTotaleLengte[$index] ?? 0);

                        if (! $totaal) {
                            $fail(__('messages.Vul eerst de totale element lengte in voor dit element'));
                            return;
                        }

                        $maxVertical = $totaal - 600;

                        if ($maxVertical < 300) {
                            $fail(__('messages.panelToShort'));
                            return;
                        }

                        if ((int) $value > $maxVertical) {
                            $fail(__('messages.De verticale positie mag maximaal ') . $maxVertical . ' mm zijn');
                        }
                    },
                ];

                $rules["panelValues.$index.waterstops.$wsIndex.horizontal"] = [
                    'required',
                    'integer',
                    function ($attribute, $value, $fail) use ($index, $wsIndex) {
                        $type = (int) ($this->panelValues[$index]['waterstops'][$wsIndex]['type'] ?? 0);
                        $max = $this->waterstopHorizontalMax($type);

                        if (! in_array($type, [960, 840, 730, 500, 300], true)) {
                            $fail(__('messages.Selecteer eerst een type waterstop'));
                            return;
                        }

                        if ((int) $value < -$max || (int) $value > $max) {
                            $fail(__('messages.De horizontale verplaatsing mag maximaal ') . $max . ' mm naar links of rechts zijn');
                        }
                    },
                ];
            }
        }

        return $rules;
    }



    public function messages(): array
    {
        return [
            'klant_naam.required' => __('messages.De klantnaam is een verplicht veld'),
            'project_naam.required' => __('messages.De projectnaam is een verplicht veld'),
            'referentie.required' => __('messages.De referentie is een verplicht veld'),
            'aflever_straat.required' => __('messages.De straat is een verplicht veld'),
            'aflever_postcode.required' => __('messages.De postcode is een verplicht veld'),
            'aflever_plaats.required' => __('messages.De plaats is een verplicht veld'),
            'aflever_land.required' => __('messages.Het land is een verplicht veld'),
            'discount.required' => __('messages.Vul aub de korting in. Als u de klant geen korting geeft, vul dan 0 in'),
            'discount.min' => __('messages.De korting kan niet lager dan 0 procent zijn'),
            'intaker.required' => __('messages.Vul aub uw naam in'),
            'fillTotaleLengte.*.min' => __('messages.De lengte moet mimimaal 500mm zijn'),
            'fillTotaleLengte.*.max' => __('messages.De lengte mag maximaal 17000mm zijn'),
            'fillTotaleLengte.*.required' => __('messages.De lengte is een verplicht veld'),
            'aantal.*.min' => __('messages.Dit moet mimimaal 1 element zijn'),
            'aantal.*.required' => __('messages.Het aantal elementen is een verplicht veld'),
            'panelValues.*.1.required' => __('messages.Vul een waarde in voor Layback'),
            'panelValues.*.1.numeric' => __('messages.Dit moet een getal zijn'),
            'panelValues.*.2.required' => __('messages.Vul een waarde in voor Cutback'),
            'panelValues.*.2.numeric' => __('messages.Dit moet een getal zijn'),
            'panelValues.*.3.required' => __('messages.Vul een waarde in voor Nok afschuining'),
            'panelValues.*.3.numeric' => __('messages.Dit moet een getal zijn'),
            'panelValues.*.3.min' => __('messages.De nokafschuining moet tussen 15 en 60 graden zijn'),
            'panelValues.*.3.max' => __('messages.De nokafschuining moet tussen 15 en 60 graden zijn'),
            'panelValues.*.4_1.min' => __('messages.Ruimte bovenkant tot vrije ruimte moet 0 of minimaal ') . '300 ' . __('messages.mm'),
            'panelValues.*.4_2.min' => __('messages.Dit moet een getal hoger dan 50 mm zijn'),
            'panelValues.*.waterstops.*.type.required' => __('messages.Selecteer een type waterstop'),
            'panelValues.*.waterstops.*.type.in' => __('messages.Selecteer een geldig type waterstop'),
            'panelValues.*.waterstops.*.vertical.required' => __('messages.Vul de verticale positie van de waterstop in'),
            'panelValues.*.waterstops.*.vertical.integer' => __('messages.Dit moet een getal zijn'),
            'panelValues.*.waterstops.*.vertical.min' => __('messages.De verticale positie moet minimaal 300 mm zijn'),
            'panelValues.*.waterstops.*.horizontal.required' => __('messages.Vul de horizontale verplaatsing van de waterstop in'),
            'panelValues.*.waterstops.*.horizontal.integer' => __('messages.Dit moet een getal zijn'),
            'kerndikte.required' => __('messages.De kerndikte is een verplicht veld'),
            'requested_delivery_date.required' => __('messages.Dit is een verplicht veld'),
        ];
    }


    public function saveOfferte()
    {
        // Dubbelklik: al bezig met opslaan
        if ($this->isSaving) {
            return;
        }

        if (!$this->validatePanelOptions()) {
            $this->dispatch('show-form-error', message: __('messages.form_has_errors'));
            return;
        }

        try {
            $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('show-form-error', message: __('messages.form_has_errors'));
            throw $e;
        }

        $offerte = Offerte::with(['offerteLines.waterstops', 'user', 'surcharges'])->findOrFail($this->offerte_id);
        $this->assertValidPanelChoice();
        $serverM2 = $this->serverM2(array_keys($this->offerteLines), $offerte->offerteLines, (string) $offerte->merk_paneel);

        $this->isSaving = true;
        $oldLinePrices = $offerte->offerteLines
            ->values()
            ->mapWithKeys(fn ($line, $index) => [$index => $line->price_per_m2]);


        DB::transaction(function () use ($offerte, $oldLinePrices, $serverM2) {
            $offerte->update([
                'klantnaam' => $this->klant_naam,
                'referentie' => $this->referentie,
                'aflever_straat' => $this->aflever_straat,
                'aflever_postcode' => $this->aflever_postcode,
                'aflever_land' => $this->aflever_land,
                'aflever_plaats' => $this->aflever_plaats,
                'intaker' => $this->intaker,
                'discount' => $this->discount,
                'merk_paneel' => $this->merk_paneel,
                'rietkleur' => $this->rietkleur,
                'toepassing' => $this->toepassing,
                'kerndikte' => $this->kerndikte,
                'project_naam' => $this->project_naam,
                'marge' => $this->marge,
                'user_id' => $this->creator_user_id,
                'status' => 'In behandeling',
                'requested_delivery_date' => $this->requested_delivery_date,
                'comment' => $this->comment,
            ]);


            // Eerst de waterstops van de bestaande orderregels opruimen, dan pas de regels zelf
            OfferteLineWaterstop::whereIn('offerte_line_id', $offerte->offerteLines->pluck('id'))->delete();
            OfferteLines::where('offerte_id', $offerte->id)->delete();

            $waterstopsByLineIndex = [];

            foreach ($this->offerteLines as $index => $key) {
                $selectedOptions = $this->selectedPanelOption[$index] ?? [];

                $waterstops = ($this->waterstopEnabled[$index] ?? false)
                    ? array_values($this->panelValues[$index]['waterstops'] ?? [])
                    : [];

                $firstWaterstop = $waterstops[0] ?? null;

                $waterstopsByLineIndex[$index] = $waterstops;

                OfferteLines::create([
                    'offerte_id' => $offerte->id,
                    'fillLb' => $this->fillLb[$index] ?? 0,
                    'fillTotaleLengte' => $this->fillTotaleLengte[$index] ?? 0,
                    'aantal' => $this->aantal[$index] ?? 0,
                    'user_id' => Auth::id(),
                    'm2' => $serverM2[$index],
                    'lb' => in_array(1, $selectedOptions) ? ($this->panelValues[$index][1] ?? 0) : 0,
                    'nokafschuining' => in_array(3, $selectedOptions) ? ($this->panelValues[$index][3] ?? 0) : 0,
                    'vrije_ruimte_1' => in_array(4, $selectedOptions) ? ($this->panelValues[$index]['4_1'] ?? 0) : 0,
                    'vrije_ruimte_2' => in_array(4, $selectedOptions) ? ($this->panelValues[$index]['4_2'] ?? 0) : 0,
                    'fillCb' => in_array(2, $selectedOptions) ? ($this->panelValues[$index][2] ?? 0) : 0,

                    'waterstop_type' => $firstWaterstop ? ($firstWaterstop['type'] ?? null) : null,
                    'waterstop_vertical' => $firstWaterstop ? ($firstWaterstop['vertical'] ?? null) : null,
                    'waterstop_horizontal' => $firstWaterstop ? ($firstWaterstop['horizontal'] ?? 0) : null,

                ]);
            }


            foreach ($offerte->offerteLines()->get()->values() as $index => $offerteLine) {
                foreach (($waterstopsByLineIndex[$index] ?? []) as $waterstop) {
                    OfferteLineWaterstop::create([
                        'offerte_line_id' => $offerteLine->id,
                        'type' => (int)$waterstop['type'],
                        'vertical' => (int)$waterstop['vertical'],
                        'horizontal' => (int)($waterstop['horizontal'] ?? 0),
                    ]);
                }
            }
        });

        $offerte->refresh();
        $offerte->load(['offerteLines.waterstops', 'user', 'surcharges']);

        app(\App\Services\PricingServices::class)->updateDocumentPricing($offerte);

        $offerte->refresh();
        $offerte->load(['offerteLines.waterstops', 'user', 'surcharges']);

        $offerteLines = $offerte->offerteLines;

        $showNokafschuining = $offerteLines->where('nokafschuining', '>', 0)->count() > 0;
        $showVrijeRuimte = $offerteLines->where('vrije_ruimte_2', '>', 0)->count() > 0;
        $showCb = $offerteLines->where('fillCb', '>', 0)->count() > 0;
        $showLb = $offerteLines->where('lb', '>', 0)->count() > 0;
        $showWaterstop = $offerteLines->contains(fn($line) => $line->waterstops->count() > 0);

        Pdf::loadView('pdf.offerte', [
            'offerte' => $offerte,
            'offerteLines' => $offerteLines,
            'showNokafschuining' => $showNokafschuining,
            'showLb' => $showLb,
            'showCb' => $showCb,
            'showVrijeRuimte' => $showVrijeRuimte,
            'showWaterstop' => $showWaterstop,
        ])->save(public_path('/storage/offertes/offerte-' . $offerte->offerte_id . '.pdf'));

        // Zie config/panel.php: render_images_enabled
        if (! config('panel.render_images_enabled')) {
            return $this->finishUpdate();
        }

        $this->dispatch('capture-panel-renders');
    }



    public function finishUpdate()
    {
        session()->flash(
            'success',
            __('messages.De offerte is bewerkt')
        );

        return $this->redirect('/offertes', navigate:true);
    }

    #[On('save-panel-render')]
    public function savePanelRender($index, $image): void
    {
        logger('render ontvangen '.$index);


        $offerteLine = OfferteLines::where('offerte_id', $this->offerte_id)
            ->orderBy('id')
            ->get()
            ->values()
            ->get($index);

        if (! $offerteLine) {
            logger('Geen offerteline gevonden '.$index);
            return;
        }


        $image = str_replace(
            'data:image/png;base64,',
            '',
            $image
        );


        $image = str_replace(' ', '+', $image);


        $filename = 'offerteline-'.$offerteLine->id.'.png';


        \Storage::disk('public')->put(
            'offertelines/renders/'.$filename,
            base64_decode($image)
        );


        $offerteLine->update([
            'render_image' => 'offertelines/renders/'.$filename
        ]);


        logger('Render opgeslagen '.$filename);
    }

    public function cancelChangeOfferte() {
        return $this->redirect('/offertes', navigate: true);
    }

    public function updateM2($index) {
        foreach($this->brands as $brands) {
            if($brands->name == $this->merk_paneel) {
                $this->werkendeBreedte = $brands->werkende_breedte;
            }
        }
           $lengtePaneel = (int)$this->fillTotaleLengte[$index];
           $werkendeBreedteM = $this->werkendeBreedte / 1000;
           $lengtePaneelM = $lengtePaneel / 1000;
           if($lengtePaneel == '0' || $this->werkendeBreedte == '0') {
               $this->m2[$index] = 0;
           }
           else {
               // Eerst per stuk afronden, zodat het totaal niet afhangt van hoe de stuks over regels verdeeld zijn
               $this->m2[$index] = round(round($lengtePaneelM * $werkendeBreedteM, 2) * intval($this->aantal[$index]), 2);
           }
    }
}
