<?php

namespace App\Livewire\Companys\PriceRules;

use App\Mail\sendUpdatedUser;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\RietLook;
use Livewire\Component;
use Livewire\WithFileUploads;

class PriceRules extends Component
{
    use WithFileUploads;

    public $looks;
    public $lookUploads = [];
    public $user;
    public $priceRules;
    public $companyPriceRules;
    public $company_id;

    public $company;


    public function render()
    {
        $this->looks = RietLook::orderBy('id')->get();

        $this->priceRules = \App\Models\PriceRules::where('company_id', 0)->where('reseller', 0)->orderBy('panel_type','asc')->get();

        $companyid = Auth::user()->companys->id;

        $this->companyPriceRules = \App\Models\PriceRules::orderBy('panel_type', 'asc')->where('company_id', $companyid)->get();
        return view('livewire.companys.pricerules.priceRules');
    }

    public function newRule() {
        return $this->redirect('/companys/pricerules/create', navigate: true);
    }

    public function editPriceRule($id) {
        return $this->redirect('/companys/pricerules/edit/'.$id, navigate: true);
    }

    public function editResellerPriceRule($id,$id2) {
        return $this->redirect('/company/'.$id2.'/pricerules/edit/'.$id, navigate: true);
    }

    public function removePriceRule($id) {
        if(Auth::user()->is_admin) {
            return $this->redirect('/companys/pricerules/remove/' . $id, navigate: true);
        }
        else {
            return $this->redirect('/dashboard', navigate: true);
        }
    }

    // Afbeelding van een look uploaden (wordt direct opgeslagen na het kiezen van een bestand)
    public function updatedLookUploads($value, $key)
    {
        if (!Auth::user()->is_admin) {
            return;
        }

        $this->validate([
            'lookUploads.' . $key => 'image|mimes:jpeg,jpg,png,webp|max:4096',
        ], [
            'lookUploads.*.image' => 'Het bestand moet een afbeelding zijn.',
            'lookUploads.*.mimes' => 'Gebruik een jpg, png of webp afbeelding.',
            'lookUploads.*.max' => 'De afbeelding mag maximaal 4 MB zijn.',
        ]);

        $look = RietLook::findOrFail($key);
        $path = $this->lookUploads[$key]->store('rietlooks', 'public');

        if ($look->image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($look->image);
        }

        $look->update(['image' => $path]);
        unset($this->lookUploads[$key]);

        session()->flash('success', 'De afbeelding van ' . $look->label . ' is opgeslagen');
    }
}
