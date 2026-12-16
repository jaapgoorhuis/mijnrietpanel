<?php

namespace App\Livewire\Companys\PriceRules;

use App\Mail\sendUpdatedUser;
use App\Models\Application;
use App\Models\Company;
use App\Models\PanelBrand;
use App\Models\PanelLook;
use App\Models\PanelType;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;

class EditCompanyPriceRules extends Component
{
    public $user;
    public $company_id;

    public $panel_brands;
    public $panel_types;
    public $panel_looks;
    public $panel_applications;

    public $panel_brand;
    public $panel_type;
    public $panel_look;
    public $toepassing;
    public $panel_price;
    public $rule_name;
    public $look;

    public $priceRule;
    public $priceRuleId;
    public $companyId;

    public $rietpanel_panel_price;
    public $company;

    // Admin mag elke bedrijfsprijsregel aanpassen, een reseller alleen die van het eigen bedrijf.
    // Draait bij het openen én opnieuw bij het opslaan.
    protected function authorizeRule(): void
    {
        $user = auth()->user();
        $rule = \App\Models\PriceRules::find($this->priceRuleId);

        abort_unless($user && $rule && (int) $rule->company_id === (int) $this->companyId, 403);

        if ($user->is_admin) {
            return;
        }

        abort_unless(
            (int) $rule->company_id > 0
            && (int) $rule->company_id === (int) $user->bedrijf_id
            && $user->companys?->is_reseller
            && ! $user->is_architect
            && ! $user->is_production_employee,
            403
        );
    }

    public function mount($id, $slug) {


        $this->companyId = $slug;
        $this->priceRuleId = $id;
        $this->authorizeRule();

        $this->priceRule = \App\Models\PriceRules::where('id', $id)->first();
        $this->panel_types = PanelType::get();

        $this->look = $this->priceRule->look;
        $rietpanelPrice = \App\Models\PriceRules::forLook($this->priceRule->panel_type, $this->look);
        $this->company = Company::where('id', $slug)->first();

        $discount = $rietpanelPrice->price/100*$this->company->discount;

        $discountedPrice = $rietpanelPrice->price - $discount;


        $this->rietpanel_panel_price = number_format( $discountedPrice, 2);

        $this->panel_type = $this->priceRule->panel_type;
        $this->panel_price = number_format( $this->priceRule->price, 2);

        $this->rule_name = $this->priceRule->rule_name;

    }
    public function render()
    {
        return view('livewire.companys.pricerules.editCompanyPriceRules');
    }

    public function rules(): array
    {
        return [
            'rule_name' => [
                'required',
                Rule::unique('price_rules', 'rule_name')->ignore($this->priceRuleId)->where(function ($query) {
                    return $query->where('company_id', $this->companyId)->where('look', $this->look);})
            ],
            'panel_type' => [
                'required',
                Rule::unique('price_rules', 'panel_type')->ignore($this->priceRuleId)->where(function ($query) {
                    return $query->where('company_id', $this->companyId)->where('look', $this->look);})
            ],
            'panel_price' => 'required'
        ];
    }

    public function messages(): array
    {
        return [
            'rule_name.required' => 'De regelnaam is een verplicht veld.',
            'rule_name.unique' => 'Er bestaat al een prijsregel met deze naam.',
            'panel_price.required' => 'De prijs is een verplicht veld.',
            'panel_type.unique' => 'Er bestaat al een regel voor deze dikte.',
        ];
    }

    public function updatePriceRule() {
        $this->authorizeRule();

        $this->validate($this->rules());


        \App\Models\PriceRules::where('id', $this->priceRuleId)->update([
            'rule_name' => $this->rule_name,
            'panel_type' => $this->panel_type,
            'price' => $this->panel_price,
        ]);


        session()->flash('success','De prijsregel is aangepast');

        return $this->redirect('/companys/pricerules', navigate: true);
    }

    public function cancelEditPriceRule() {
        return $this->redirect('/companys/pricerules', navigate: true);
    }
}
