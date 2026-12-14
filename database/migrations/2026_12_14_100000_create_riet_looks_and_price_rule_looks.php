<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Meerprijs per m² (per kerndikte) van Gemêleerde look t.o.v. de huidige prijs
    private const GEMELEERD_MEERPRIJS = 20;

    public function up(): void
    {
        Schema::create('riet_looks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // waarde zoals opgeslagen bij orders/offertes
            $table->string('image')->nullable();
            $table->timestamps();
        });

        foreach (['New look', 'Old look', 'Gemêleerd'] as $name) {
            DB::table('riet_looks')->insert([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('price_rules', function (Blueprint $table) {
            $table->string('look')->default('Old look')->after('rule_name');
        });

        // Bestaande prijsregels (algemeen én per bedrijf/reseller) waren voor Old look en New look
        // gelijk. Kopieer ze naar New look en maak Gemêleerd met +€20 per m².
        $bestaand = DB::table('price_rules')->get();

        foreach ($bestaand as $regel) {
            foreach (['New look' => 0, 'Gemêleerd' => self::GEMELEERD_MEERPRIJS] as $look => $meerprijs) {
                $kopie = (array) $regel;
                unset($kopie['id']);
                $kopie['look'] = $look;
                $kopie['price'] = round((float) $regel->price + $meerprijs, 2);
                // Datums van het origineel behouden, zodat open orders niet ten onrechte
                // de melding 'prijzen gewijzigd' krijgen (alleen Gemêleerd is echt nieuw).
                if ($meerprijs > 0) {
                    $kopie['updated_at'] = now();
                }
                DB::table('price_rules')->insert($kopie);
            }
        }
    }

    public function down(): void
    {
        DB::table('price_rules')->whereIn('look', ['New look', 'Gemêleerd'])->delete();

        Schema::table('price_rules', function (Blueprint $table) {
            $table->dropColumn('look');
        });

        Schema::dropIfExists('riet_looks');
    }
};
