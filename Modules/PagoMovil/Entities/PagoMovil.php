<?php

namespace Modules\PagoMovil\Entities;

use Modules\Gateway\Entities\Gateway;
use Modules\PagoMovil\Scope\PagoMovilScope;

/**
 * Configuración de Pago Móvil: es la fila de `gateways` con alias pagomovil.
 * `name` es el nombre que ve el cliente y `data` guarda el resto de campos en JSON.
 */
class PagoMovil extends Gateway
{
    protected $table = 'gateways';

    protected static function booted()
    {
        static::addGlobalScope(new PagoMovilScope);
    }
}
