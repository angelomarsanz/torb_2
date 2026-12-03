<?php

/** Vincula mensajes con solicitudes vigentes y respuestas del destinatario autenticado. */
namespace Reda\RedaAlojamiento\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EstadoSolicitudInformacionService
{
    /** Añade al mensaje la solicitud vigente, su estado de respuesta y los segundos restantes. */
    public function adjuntar(Collection $mensajes, int $usuarioId): void
    {
        $ahora = now();
        $destinatarios = DB::table('destinatarios_informacion_mediacion as d')
            ->join('solicitudes_informacion_mediacion as s', 's.id', '=', 'd.solicitud_id')
            ->where('d.usuario_id', $usuarioId)->whereIn('d.mensaje_id', $mensajes->pluck('id'))
            ->where('s.vence_en', '>', $ahora)
            ->get(['d.mensaje_id', 'd.solicitud_id', 's.vence_en'])->keyBy('mensaje_id');
        $ids = $destinatarios->pluck('solicitud_id');
        $respondidas = DB::table('respuestas_informacion_mediacion')->where('usuario_id', $usuarioId)
            ->whereIn('solicitud_id', $ids)->pluck('solicitud_id')->all();
        $archivosAnteriores = DB::table('archivos_informacion_mediacion')->where('usuario_id', $usuarioId)
            ->where('tipo', 'respuesta')->whereIn('solicitud_id', $ids)->pluck('solicitud_id')->all();

        $mensajes->each(function ($mensaje) use ($destinatarios, $respondidas, $archivosAnteriores, $ahora) {
            $destinatario = $destinatarios->get($mensaje->id);
            if (!$destinatario) {
                return;
            }
            $mensaje->solicitud_informacion_id = $destinatario->solicitud_id;
            $mensaje->solicitud_respondida = in_array($destinatario->solicitud_id, $respondidas)
                || in_array($destinatario->solicitud_id, $archivosAnteriores);
            $mensaje->solicitud_vigencia_segundos = max(0, Carbon::parse($destinatario->vence_en)->timestamp - $ahora->timestamp);
        });
    }
}
