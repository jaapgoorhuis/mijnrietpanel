<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Order- en offertenummers: jaar + oplopend nummer (260600, 260601, ... en in 2027 270600).
// Het hoogste uitgegeven nummer wordt onthouden, zodat het nummer van een verwijderde order
// of offerte nooit opnieuw wordt uitgegeven.
class DocumentNumber
{
    private const TYPES = [
        'order' => ['orders', 'order_id'],
        'offerte' => ['offerte', 'offerte_id'],
    ];

    public static function next(string $type): int
    {
        [$table, $column] = self::TYPES[$type];
        $year = date('y');

        return DB::transaction(function () use ($type, $table, $column, $year) {
            // Zolang de migratie nog niet gedraaid is, werkt het zonder teller
            $hasCounter = Schema::hasTable('document_counters');
            $last = 0;

            if ($hasCounter) {
                DB::table('document_counters')->insertOrIgnore(['type' => $type, 'last_number' => 0]);
                $last = (int) DB::table('document_counters')->where('type', $type)->lockForUpdate()->value('last_number');

                if (! str_starts_with((string) $last, $year)) {
                    $last = 0;
                }
            }

            $highest = (int) DB::table($table)
                ->where($column, 'like', $year.'%')
                ->max(DB::raw("CAST($column AS UNSIGNED)"));

            $highest = max($highest, $last);
            $next = $highest ? $highest + 1 : (int) ($year.'0600');

            if ($hasCounter) {
                DB::table('document_counters')->where('type', $type)->update(['last_number' => $next]);
            }

            return $next;
        });
    }
}
