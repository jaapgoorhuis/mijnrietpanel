<?php

namespace App\Models\Concerns;

trait HasRietkleurLabel
{
    /**
     * Weergavenaam van de rietkleur. De opgeslagen waarde blijft ongewijzigd,
     * gebruik dit overal waar de kleur getoond wordt: $model->rietkleur_label
     */
    public function getRietkleurLabelAttribute(): string
    {
        if ($this->rietkleur === 'Gemêleerd') {
            return __('messages.Gemêleerde look');
        }

        return (string) $this->rietkleur;
    }
}
