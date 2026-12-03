<?php

/** Representa un evento inmutable de auditoría asociado a una mediación. */
namespace Reda\RedaAlojamiento\Models\Disputa;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class EventoMediacion extends Model
{
    protected $table = 'eventos_mediacion';
    protected $guarded = [];

    /** Impide modificar eventos históricos. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los eventos de mediación son inmutables.'));
        static::deleting(fn () => throw new LogicException('Los eventos de mediación no se eliminan fuera del reinicio autorizado.'));
    }
}
