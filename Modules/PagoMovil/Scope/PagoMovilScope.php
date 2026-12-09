<?php

namespace Modules\PagoMovil\Scope;

use Illuminate\Database\Eloquent\{
    Builder,
    Model,
    Scope
};

/**
 * Limita las consultas de la entidad PagoMovil a la fila del gateway con alias pagomovil.
 */
class PagoMovilScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('alias', 'pagomovil');
    }
}
