<?php

/** Representa una respuesta privada de un destinatario a una solicitud de mediación. */
namespace Reda\RedaAlojamiento\Models\Disputa;

use Illuminate\Database\Eloquent\Model;

class RespuestaInformacion extends Model
{
    protected $table = 'respuestas_informacion_mediacion';
    protected $guarded = [];
}
