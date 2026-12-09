<?php

/** Vincula mensajes con solicitudes y contenido privado autorizado de información adicional. */
namespace Reda\RedaAlojamiento\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EstadoSolicitudInformacionService
{
    /** Restringe los mensajes de solicitud a su destinatario, incluso si faltan metadatos. */
    public static function filtrarDestinatario(Builder $consulta, int $usuarioId): void
    {
        $consulta->whereNotExists(function ($subconsulta) {
            $subconsulta->select(DB::raw(1))->from('destinatarios_informacion_mediacion as d')
                ->whereColumn('d.mensaje_id', 'messages.id');
        })->orWhereExists(function ($subconsulta) use ($usuarioId) {
            $subconsulta->select(DB::raw(1))->from('destinatarios_informacion_mediacion as d')
                ->whereColumn('d.mensaje_id', 'messages.id')->where('d.usuario_id', $usuarioId);
        });
    }

    /** Añade al mensaje la solicitud vigente, su estado y el contenido privado del destinatario. */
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
        $this->adjuntarContenido($mensajes, $usuarioId, null);
    }

    /** Añade contenido privado del destinatario o de la mediación autorizada al chat administrativo. */
    public function adjuntarContenido(Collection $mensajes, ?int $usuarioId, ?int $disputaId): void
    {
        if ($mensajes->isEmpty()) {
            return;
        }

        $consulta = DB::table('destinatarios_informacion_mediacion as d')
            ->join('solicitudes_informacion_mediacion as s', 's.id', '=', 'd.solicitud_id')
            ->leftJoin('users as u', 'u.id', '=', 'd.usuario_id')
            ->whereIn('d.mensaje_id', $mensajes->pluck('id'));
        if ($usuarioId !== null) {
            $consulta->where('d.usuario_id', $usuarioId);
        } else {
            if ($disputaId === null) {
                throw new \InvalidArgumentException('Se requiere una mediación autorizada.');
            }
            $consulta->where('s.disputa_id', $disputaId);
        }
        $destinatarios = $consulta->get([
            'd.mensaje_id', 'd.solicitud_id', 'd.usuario_id', 'u.first_name', 'u.last_name',
        ])->keyBy('mensaje_id');
        if ($destinatarios->isEmpty()) {
            return;
        }

        $ids = $destinatarios->pluck('solicitud_id')->unique();
        $respuestas = DB::table('respuestas_informacion_mediacion')
            ->whereIn('solicitud_id', $ids)
            ->whereIn('usuario_id', $destinatarios->pluck('usuario_id')->unique())
            ->orderBy('created_at')->orderBy('id')->get()->groupBy('solicitud_id');
        $archivos = DB::table('archivos_informacion_mediacion')
            ->whereIn('solicitud_id', $ids)->orderBy('id')->get()->groupBy('solicitud_id');

        foreach ($mensajes as $mensaje) {
            $destinatario = $destinatarios->get($mensaje->id);
            if (!$destinatario) {
                continue;
            }
            $archivosSolicitud = $archivos->get($destinatario->solicitud_id, collect());
            $propias = $respuestas->get($destinatario->solicitud_id, collect())
                ->where('usuario_id', $destinatario->usuario_id)->values();
            $complementos = $archivosSolicitud->where('tipo', 'solicitud')->values();
            $adjuntos = $archivosSolicitud->where('tipo', 'respuesta')
                ->where('usuario_id', $destinatario->usuario_id)->values();
            $administrador = $usuarioId === null;
            $mensaje->informacion_privada_html = view('reda-alojamiento::disputa.disputas.informacion_privada_chat', [
                'destinatario' => $destinatario,
                'administrador' => $administrador,
                'complementos' => $complementos,
                'respuestas' => $propias,
                'adjuntos' => $adjuntos,
            ])->render();
        }
    }
}
