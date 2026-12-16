<?php

namespace App\Livewire\MyCompany;

use App\Models\Company;
use App\Models\PriceRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;


class MyCompany extends Component
{
    use WithFileUploads;

    public $company;

    public $files;

    public $straat;
    public $postcode;
    public $plaats;
    public $basicPriceRules;
    public $looks;
    public $companyDiscount;

    public function render()
    {
        $this->company = Company::where('id', Auth::user()->bedrijf_id)->first();
        $this->companyDiscount = $this->company->discount;
        $this->looks = \App\Models\RietLook::orderBy('id')->get();
        $this->basicPriceRules = PriceRules::where('company_id', '0')->where('reseller', 0)->orderBy('look')->orderBy('panel_type')->get();
        $this->straat = $this->company->straat;
        $this->postcode = $this->company->postcode;
        $this->plaats = $this->company->plaats;

            return view('livewire.myCompany.myCompany');

    }

    protected $rules = [
        'files' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
    ];

    public function messages(): array
    {
        return [
            'files.required' => 'Het is verplicht om een bestand te uploaden.',
            'files.mimes' => 'Alle bestanden moeten een afbeeldingbestand zijn.',
            'files.max' => 'Alle bestanden mogen niet groter dan 2MB zijn.',
        ];
    }


    public function uploadCompanyLogo()
    {
        $this->validate();
        if ($this->files) {
            // Naam en extensie bepaalt de server, nooit de bestandsnaam uit de browser
            $extension = match ($this->files->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => null,
            };

            if (! $extension) {
                $this->addError('files', 'Alle bestanden moeten een afbeeldingbestand zijn.');
                return;
            }

            $filename = \Illuminate\Support\Str::random(40) . '.' . $extension;
            $this->files->storeAs(path: '/companylogos', name: $filename, options: 'public');

            \App\Models\Company::where('id', Auth::user()->bedrijf_id)->update([
                'logo' => $filename,
            ]);

            session()->flash('success', 'Het logo is geupload.');
            return $this->redirect('/mycompany', navigate: true);
        } else {
            session()->flash('error', 'Upload één afbeelding.');
        }

    }

    public function priceRules() {
        return $this->redirect('/companys/pricerules', navigate: true);
    }

    public function updateCompany() {

        $this->validate([
            'straat' => 'required',
            'postcode' => 'required',
            'plaats' => 'required',
        ],
            [
                'straat.required' => 'De straat is verplicht.',
                'postcode.required' => 'De postcode is verplicht.',
                'plaats.required' => 'De plaats is verplicht.',
            ]
        );

            Company::where('id', Auth::user()->bedrijf_id)->update(
                [
                    'straat' => $this->straat,
                    'postcode' => $this->postcode,
                    'plaats' => $this->plaats
                ]
            );
            session()->flash('success', 'Het bedrijf is geupdate.');
            return $this->redirect('/mycompany', navigate: true);

    }


}
