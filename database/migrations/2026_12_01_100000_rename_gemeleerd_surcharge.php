<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = 'Meerprijs Gemêleerd riet (per element)';
    private const NEW = 'Meerprijs Gemêleerde look (per element)';

    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    // Ook de al opgeslagen toeslagregels op orders en offertes krijgen de nieuwe naam
    private function rename(string $from, string $to): void
    {
        foreach (['surcharges', 'order_surcharges', 'offerte_surcharges'] as $table) {
            DB::table($table)
                ->where('rule', 'gemeleerd')
                ->where('name', $from)
                ->update(['name' => $to]);
        }
    }
};
