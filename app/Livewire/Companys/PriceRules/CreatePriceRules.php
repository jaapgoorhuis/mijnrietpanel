<?php

namespace App\Livewire\Companys\PriceRules;

use App\Mail\sendUpdatedUser;
use App\Models\Application;
use App\Models\PanelBrand;
use App\Models\PanelLook;
use App\Models\PanelType;
use App\Models\RietLook;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CreatePriceRules extends Component
{
    use \App\Livewire\Concerns\AdminOnly;

    public $user;
    public $priceRules;
    public $company_id;

    public $panel_brands;
    public $panel_types;
    public $panel_looks;
    public $panel_applications;

    public $panel_brand = 1;
    public $panel_type = 0;
    public $panel_look = 1;
    public $toepassing = 1;
    public $panel_price;
    public $rule_name;
    public $look = 'New look';
    public $looks;


    public function mount() {

        $this->panel_types = PanelType::get();
        $this->looks = RietLook::orderBy('id')->get();
    }
    public function render()
    {
        if(Auth::user()->is_admin) {
            return view('livewire.companys.pricerules.createPriceRules');
        } else {
            return $this->redirect('/dashboard', navigate: true);
        }
    }

    public function rules(): array
    {
        return [
            'look' => 'required|exists:riet_looks,name',
            'rule_name' => 'required',
            'panel_type' => [
                'required',
                Rule::unique('price_rules', 'panel_type')->where(fn ($query) => $query
                    ->where('company_id', 0)
                    ->where('look', $this->look)),
            ],
            'panel_price' => 'required'
    ];}

    public function messages(): array
    {
        return [
            'rule_name.required' => 'De regelnaam is een verplicht veld.',
            'panel_price.required' => 'De prijs is een verplicht veld.',
            'panel_type.unique' => 'Er bestaat al een regel voor deze dikte binnen deze look.',
        ];
    }

    public function createPriceRule() {

        if($this->panel_type ==0) {
            $this->validate(['look' => 'required|exists:riet_looks,name', 'rule_name' => 'required', 'panel_price' => 'required']);
            \App\Models\PriceRules::create([
                'rule_name' => $this->rule_name,
                'look' => $this->look,
                'panel_type' => $this->panel_type,
                'price' => $this->panel_price,
                'company_id' => 0,
                'reseller' => 0
            ]);

        } else {
            $this->validate($this->rules());

            // Algemene prijsregel voor deze look en dikte
            \App\Models\PriceRules::create([
                'rule_name' => $this->rule_name,
                'look' => $this->look,
                'panel_type' => $this->panel_type,
                'price' => $this->panel_price,
                'company_id' => 0,
                'reseller' => 0
            ]);

            // En voor elke reseller (bedrijf met eigen prijsregels)
            $resellers = \App\Models\PriceRules::where('company_id', '!=', 0)
                ->select('company_id', 'reseller')
                ->distinct()
                ->get();

            foreach ($resellers as $reseller) {
                $exists = \App\Models\PriceRules::where('company_id', $reseller->company_id)
                    ->where('panel_type', $this->panel_type)
                    ->where('look', $this->look)
                    ->exists();

                if (!$exists) {
                    \App\Models\PriceRules::create([
                        'rule_name' => $this->rule_name,
                        'look' => $this->look,
                        'panel_type' => $this->panel_type,
                        'price' => $this->panel_price,
                        'company_id' => $reseller->company_id,
                        'reseller' => $reseller->reseller
                    ]);
                }
            }
        }

        return $this->redirect('/companys/pricerules', navigate: true);
    }

    public function cancelCreatePriceRule() {
        return $this->redirect('/companys/pricerules', navigate: true);
    }
}
