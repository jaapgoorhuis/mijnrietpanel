<?php

namespace App\Livewire\AccountRequests;

use App\Mail\sendUpdatedUser;
use App\Models\Company;
use App\Models\Order;
use App\Models\Subcontractors;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use function Spatie\LaravelPdf\Support\pdf;

class EditAccountRequests extends Component
{
    use \App\Livewire\Concerns\AdminOnly;

    public $users;

    public $lang;

    public $company_id;

    public $user;
    public $user_id;

    public $rol;

    public $bedrijfsnaam;

    public $status;
    public $companys;
    public $gebruikersnaam;
    public $email;
    public $phone;
    public $oldStatus;
    public $bill_email;
    public $oldCompany;
    public $message;

    public function mount($id) {
        $this->user_id = $id;

        $this->user = User::where('id', $this->user_id)->first();


        $this->lang = $this->user->lang;
        $this->company_id = $this->user->bedrijf_id;
        $this->gebruikersnaam = $this->user->name;
        $this->email = $this->user->email;
        $this->bedrijfsnaam = $this->user->bedrijfsnaam;
        $this->phone = $this->user->phone;
        $this->status = $this->user->is_active;
        $this->oldStatus = $this->user->is_active;
        $this->bill_email = $this->user->bill_email;
        $this->oldCompany = $this->user->bedrijf_id;

        if($this->user->is_architect) {
            $this->rol = 1;
        } elseif($this->user->is_production_employee) {
            $this->rol = 2;
        } else {
            $this->rol = 0;
        }

        $search = trim(mb_strtolower($this->bedrijfsnaam));
        if ($search === '') return;


        // Controleer of er een exacte match is als substring in de database
        $exists = Subcontractors::whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
            ->exists();

        $subcontractor = Subcontractors::whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
            ->first();

        if ($exists) {
            if($subcontractor) {
                $headCompany = Company::where('id', $subcontractor->company_id)->first();
                $this->message = 'Let op: Het bedrijf ' . $subcontractor->name . ' is een onderaannemer van het bedrijf ' . $headCompany->bedrijfsnaam . '. Je kunt het bedrijf alsnog toevoegen.';
            }
        }
    }
     public function render()
     {



         $this->companys = Company::get();
         if(Auth::user()->is_admin) {
             return view('livewire.accountRequests.editAccountRequest');
         } else {
             return $this->redirect('/dashboard', navigate: true);
         }
     }

    public function rules(): array
    {
        return [
            'status' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'De status is een verplicht veld.',
        ];
    }

    public function updateUser($id) {
        $this->validate($this->rules());

        if ($this->rol == 0) {
            $architect = 0;
            $production_employee = 0;
        }
        elseif($this->rol == 1) {
            $architect = 1;
            $production_employee = 0;
        } elseif ($this->rol == 2) {
            $architect = 0;
            $production_employee = 1;
        } else {
            $architect = 0;
            $production_employee = 0;
        }

        $user = User::findOrFail($id);

        User::where('id', $id)->update([
            'bedrijf_id' => $this->company_id,
            'name' => $this->gebruikersnaam,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => $this->status,
            'is_architect' => $architect,
            'is_production_employee' => $production_employee,
            'lang' => $this->lang,
        ]);

        $company = Company::findOrFail($this->company_id);

        // bedrijf billing email updaten
        if (
            $company &&
            empty($user->company->bill_email)
        ) {

            $company->update([
                'bill_email' => $this->email,
            ]);

        }

         if($this->oldCompany != $this->company_id && $this->oldStatus != $this->status) {
            session()->flash('success','De gebruiker is toegevoegd aan een bedrijf, en de status van het account is bijgewerkt. Er is een email verstuurd naar het bijbehorende email adres dat de status van het account is geupdate');
             Mail::to($this->email)->send(new sendUpdatedUser($this->status,$this->lang));
        }
        else if($this->oldCompany != $this->company_id) {
            session()->flash('success','De gebruiker is toegevoegd aan een bedrijf. Je kunt de gebruiker terug vinden onder het kopje bedrijven -> bedrijfsgebruikers');
        }
        else if($this->oldStatus != $this->status) {
            Mail::to($this->email)->send(new sendUpdatedUser($this->status,$this->lang));
            session()->flash('success','De gebruiker is aangepast. Er is een email verstuurd naar het bijbehorende email adres dat de status van het account is geupdate. LET OP! de gebruiker is niet toegekent aan een bedrijf en kan geen orders plaatsen');
        }
        else {
            session()->flash('success','Er zijn geen gegevens aan de gebruiker aangepast.');
        }

        return $this->redirect('/accountrequests', navigate: true);
    }

    public function cancelEditAccountRequest() {
        return $this->redirect('/accountrequests', navigate: true);
    }

    public function addCompany() {
        $companys = Company::where('bedrijfsnaam', $this->bedrijfsnaam)->get();


        if(count($companys)) {
            session()->flash('error','Dit bedrijf bestaat al.');
        }else {
            Company::create([
                'bedrijfsnaam' => $this->bedrijfsnaam,
                'bill_email' => $this->bill_email,
                'discount' => 0
            ]);
            session()->flash('success','Het bedrijf is toegevoegd.');
        }
    }
}
