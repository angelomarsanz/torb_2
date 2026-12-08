<?php

/**
 * Resumen: Crea la fila de la pasarela Pago Móvil en la tabla gateways, desactivada y sin datos de cobro.
 * Es necesaria porque el sistema solo reconoce un addon de pago si su fila existe; así activar el módulo
 * nunca deja el checkout sin su registro. Es idempotente (no duplica ni sobrescribe una configuración existente),
 * no modifica el esquema y no toca otras pasarelas. El administrador completa los datos desde
 * Addons > Pago Móvil > Settings y activa el medio de pago.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ALIAS = 'pagomovil';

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
            'name'        => 'Pago Móvil',
            'sandbox'     => 1,
            'data'        => json_encode(['name' => 'Pago Móvil', 'status' => '0']),
            'instruction' => null,
            'image'       => 'thumbnail.png',
            'status'      => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    /**
     * Retira la fila de Pago Móvil.
     */
    public function down(): void
    {
        if (Schema::hasTable('gateways')) {
            DB::table('gateways')->where('alias', self::ALIAS)->delete();
        }
    }
};
