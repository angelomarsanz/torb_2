<?php

namespace Modules\BinanceUsdt\Scope;

use Illuminate\Database\Eloquent\{
    Builder,
    Model,
    Scope
};

/**
 * Limita las consultas de la entidad BinanceUsdt a la fila del gateway con alias binanceusdt.
 */
class BinanceUsdtScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('alias', 'binanceusdt');
    }
}
