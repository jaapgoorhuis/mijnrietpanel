<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('document_counters')) {
            Schema::create('document_counters', function (Blueprint $table) {
                $table->string('type', 20)->primary();
                $table->unsignedBigInteger('last_number')->default(0);
            });
        }

        // Beginnen bij het hoogste nummer van dit jaar dat nu al bestaat
        $year = date('y');

        foreach (['order' => ['orders', 'order_id'], 'offerte' => ['offerte', 'offerte_id']] as $type => [$table, $column]) {
            $highest = (int) DB::table($table)
                ->where($column, 'like', $year.'%')
                ->max(DB::raw("CAST($column AS UNSIGNED)"));

            DB::table('document_counters')->updateOrInsert(['type' => $type], ['last_number' => $highest]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_counters');
    }
};
