<?php

/** Modelo y contextos de textos predefinidos, incluidas solicitudes de información. */
namespace Reda\RedaAlojamiento\Models;

use Illuminate\Database\Eloquent\Model;

class PlantillaTexto extends Model
{
    public const CONTEXTO_PAGO = 'mensaje_anfitrion';
    public const CONTEXTO_RESERVA = 'mensaje_reserva';
    public const CONTEXTO_MEDIACION = 'mensaje_mediacion';
    public const CONTEXTO_SOLICITUD_INFORMACION = 'solicitud_informacion';

    protected $table = 'plantillas_textos';
    protected $fillable = ['contexto', 'nombre', 'contenido', 'orden'];
}
