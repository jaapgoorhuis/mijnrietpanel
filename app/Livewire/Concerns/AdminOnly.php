<?php

namespace App\Livewire\Concerns;

/**
 * boot() draait bij elk verzoek aan het component, dus ook bij acties zoals opslaan
 * en verwijderen. Een controle in alleen mount() of render() is niet genoeg.
 */
trait AdminOnly
{
    public function bootAdminOnly(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
    }
}
