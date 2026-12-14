<?php

use App\Models\Offerte;
use App\Models\Order;
use App\Services\PricingServices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gemêleerde look is nu een eigen prijsregel (zie riet_looks / price_rules.look)
     * en geen toeslag per element meer.
     */
    public function up(): void
    {
        DB::table('surcharges')->where('rule', 'gemeleerd')->delete();

        // Open documenten opnieuw doorrekenen: toeslagregel verdwijnt en de
        // m²-prijs komt uit de prijsregel van de look. Bevestigde orders blijven ongewijzigd.
        $service = app(PricingServices::class);

        Offerte::where('rietkleur', 'Gemêleerd')->get()->each(
            fn ($offerte) => $service->updateDocumentPricing($offerte)
        );

        Order::where('rietkleur', 'Gemêleerd')->where('status', '!=', 'Bevestigd')->get()->each(
            fn ($order) => $service->updateDocumentPricing($order)
        );
    }

    public function down(): void
    {
        // Niet terug te draaien: de toeslag bestaat niet meer.
    }
};
