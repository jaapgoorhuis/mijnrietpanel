<?php

namespace App\Livewire\Surcharges;

use App\Mail\sendUpdatedUser;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class Surcharges extends Component
{
    public $surcharges;


    public function render()
    {
        $user = Auth::user();

        // Admins beheren de toeslagen; gewone gebruikers (ook resellers) mogen ze alleen bekijken.
        // Architecten en productiemedewerkers zien geen prijzen.
        $mayView = $user->is_admin || (!$user->is_architect && !$user->is_production_employee);

        if ($mayView) {
            $this->surcharges = \App\Models\Surcharges::orderBy('id')->get();
            return view('livewire.surcharges.surcharges');
        } else {
            return $this->redirect('/dashboard', navigate: true);
        }
    }

    public function newSurcharge() {
        if (!Auth::user()->is_admin) {
            return $this->redirect('/dashboard', navigate: true);
        }

        return $this->redirect('/surcharges/create', navigate: true);
    }

    public function editSurcharge($id) {
        if (!Auth::user()->is_admin) {
            return $this->redirect('/dashboard', navigate: true);
        }

        return $this->redirect('/surcharges/edit/'.$id, navigate: true);
    }

    public function removeSurcharges($id) {
        if(Auth::user()->is_admin) {
            return $this->redirect('/surcharges/remove/' . $id, navigate: true);
        }
        else {
            return $this->redirect('/dashboard', navigate: true);
        }
    }
}
