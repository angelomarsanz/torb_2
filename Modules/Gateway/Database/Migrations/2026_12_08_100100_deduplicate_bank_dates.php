<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limpieza idempotente de bank_dates: elimina únicamente filas exactamente duplicadas
 * (misma reserva y misma fecha), conservando la de menor id. Corrige los duplicados que
 * generaba PaymentController::update() al insertar dentro del bucle. No cambia el esquema.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bank_dates')) {
            return;
        }

        $idsConservados = DB::table('bank_dates')
            ->selectRaw('MIN(id) as id')
            ->groupBy('booking_id', 'date')
            ->pluck('id')
            ->all();

        if (empty($idsConservados)) {
            return;
        }

        DB::table('bank_dates')
            ->whereNotIn('id', $idsConservados)
            ->chunkById(500, function ($filas) {
                DB::table('bank_dates')->whereIn('id', $filas->pluck('id'))->delete();
            });
    }

    public function down(): void
    {
        // Los duplicados eliminados eran filas redundantes; no se pueden ni se deben restaurar.
    }
};
