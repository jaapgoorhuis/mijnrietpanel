<?php

namespace App\Livewire\Concerns;

use App\Models\PanelType;
use App\Models\PriceRules;
use App\Models\Supliers;
use Illuminate\Validation\ValidationException;

// Alles waar de prijs van afhangt wordt hier op de server gecontroleerd of berekend.
// Waarden die uit de browser komen kunnen door de gebruiker zijn aangepast.
trait ServerSidePricing
{
    protected function assertValidPanelChoice(): void
    {
        $panelType = PanelType::where('name', $this->kerndikte)->first();

        if (! $panelType || ! PriceRules::forLook($panelType->id, $this->rietkleur)) {
            $this->failPricing('kerndikte', __('messages.De kerndikte is een verplicht veld'));
        }

        if (! in_array($this->rietkleur, ['Old look', 'New look', 'Gemêleerd'], true)) {
            $this->failPricing('rietkleur', __('messages.form_has_errors'));
        }
    }

    /**
     * De m² per regel, berekend uit lengte, aantal en de werkende breedte uit de database.
     * Een bestaande regel waarvan lengte, aantal en merk niet gewijzigd zijn houdt zijn opgeslagen m².
     *
     * @return array<int|string, float>
     */
    protected function serverM2(iterable $lineKeys, iterable $existingLines = [], ?string $existingBrand = null): array
    {
        $stored = [];

        if ($existingBrand !== null && $existingBrand === $this->merk_paneel) {
            foreach ($existingLines as $line) {
                $stored[(int) $line->fillTotaleLengte.'|'.(int) $line->aantal][] = (float) $line->m2;
            }
        }

        $result = [];
        $width = null;

        foreach ($lineKeys as $index) {
            $length = $this->fillTotaleLengte[$index] ?? null;
            $amount = $this->aantal[$index] ?? null;

            if (! is_numeric($length) || $length < 500) {
                $this->failPricing("fillTotaleLengte.$index", __('messages.De lengte moet mimimaal 500mm zijn'));
            }

            if (! is_numeric($amount) || $amount < 1) {
                $this->failPricing("aantal.$index", __('messages.Dit moet mimimaal 1 element zijn'));
            }

            $key = (int) $length.'|'.(int) $amount;

            if (! empty($stored[$key])) {
                $result[$index] = array_shift($stored[$key]);
                continue;
            }

            if ($width === null) {
                $column = $this->toepassing === 'Wand' ? 'toepassing_wand' : 'toepassing_dak';
                $width = (float) Supliers::where('name', $this->merk_paneel)
                    ->orderByDesc($column)
                    ->value('werkende_breedte');

                if ($width <= 0) {
                    $this->failPricing('merk_paneel', __('messages.form_has_errors'));
                }
            }

            // Eerst per stuk afronden, zodat het totaal niet afhangt van hoe de stuks over regels verdeeld zijn
            $result[$index] = round(round(((int) $length / 1000) * ($width / 1000), 2) * (int) $amount, 2);
        }

        return $result;
    }

    private function failPricing(string $field, string $message): never
    {
        $this->isSaving = false;
        $this->dispatch('show-form-error', message: __('messages.form_has_errors'));

        throw ValidationException::withMessages([$field => $message]);
    }
}
