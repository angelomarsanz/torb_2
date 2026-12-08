<?php

/**
 * Resumen: Crea la fila de la pasarela Binance - USDT en la tabla gateways, desactivada y sin datos de cobro.
 * Es necesaria porque el sistema solo reconoce un addon de pago si su fila existe; así activar el módulo
 * nunca deja el checkout sin su registro. Es idempotente (no duplica ni sobrescribe una configuración existente),
 * no modifica el esquema y no toca otras pasarelas. El administrador completa los datos desde
 * Addons > Binance - USDT > Settings y activa el medio de pago.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ALIAS = 'binanceusdt';

    /**
     * Inserta la fila inicial si todavía no existe.
     */
    public function up(): void
    {
        if (!Schema::hasTable('gateways')) {
            return;
        }

        if (DB::table('gateways')->where('alias', self::ALIAS)->exists()) {
            return;
        }

        DB::table('gateways')->insert([
            'alias'       => self::ALIAS,
            'name'        => 'Binance - USDT',
            'sandbox'     => 1,
            'data'        => json_encode(['name' => 'Binance - USDT', 'status' => '0']),
            'instruction' => null,
            'image'       => 'thumbnail.png',
            'status'      => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    /**
     * Retira la fila de Binance - USDT.
     */
    public function down(): void
    {
        if (Schema::hasTable('gateways')) {
            DB::table('gateways')->where('alias', self::ALIAS)->delete();
        }
    }
};
