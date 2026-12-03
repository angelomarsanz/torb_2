<?php

/** Registra en una bitácora las acciones y transiciones persistidas en una mediación. */
namespace Reda\RedaAlojamiento\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Reda\RedaAlojamiento\Models\Disputa\Disputa;
use RuntimeException;

class DisputaHistorialObserver
{
    private const CAMPOS_AUDITABLES = [
        'estado', 'paso_actual', 'id_usuario_agente_asignado', 'prioridad',
        'motivo', 'descripcion', 'documentos_turista', 'documentos_anfitrion', 'documentos_agente',
    ];

    /** Registra la creación, incluido el estado inicial y la identidad disponible del iniciador. */
    public function created(Disputa $disputa): void
    {
        $this->registrar($disputa, 'mediacion_creada', array_intersect_key(
            $disputa->getAttributes(),
            array_flip(self::CAMPOS_AUDITABLES)
        ));
    }

    /** Registra cambios de estado, asignación, relato y archivos realizados después de crear el caso. */
    public function updated(Disputa $disputa): void
    {
        $cambios = array_intersect_key($disputa->getChanges(), array_flip(self::CAMPOS_AUDITABLES));
        if (!$cambios) {
            return;
        }
        $datos = [];
        foreach ($cambios as $campo => $nuevo) {
            $datos[$campo] = ['anterior' => $disputa->getOriginal($campo), 'nuevo' => $nuevo];
        }
        $accion = array_key_exists('estado', $cambios) || array_key_exists('paso_actual', $cambios)
            ? 'estado_cambiado'
            : (array_key_exists('id_usuario_agente_asignado', $cambios) ? 'asignacion_cambiada' : 'datos_mediacion_cambiados');
        $this->registrar($disputa, $accion, $datos);
    }

    /** Inserta la bitácora en la misma conexión que la mediación y determina el actor autenticado. */
    private function registrar(Disputa $disputa, string $accion, array $datos): void
    {
        $adminId = Auth::guard('admin')->id();
        $usuarioId = Auth::guard('users')->id();
        if ($adminId) {
            $actorTipo = 'soporte';
            $actorId = (int) $adminId;
        } elseif ($usuarioId && in_array((int) $usuarioId, [
            (int) $disputa->id_usuario_anfitrion, (int) $disputa->id_usuario_turista,
        ], true)) {
            $actorTipo = 'participante';
            $actorId = (int) $usuarioId;
        } else {
            $actorTipo = 'sistema';
            $actorId = null;
        }
        $insertado = DB::table('eventos_mediacion')->insert([
            'disputa_id' => $disputa->id,
            'actor_tipo' => $actorTipo,
            'actor_id' => $actorId,
            'accion' => $accion,
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if (!$insertado) {
            throw new RuntimeException('No se pudo registrar el evento de auditoría de la mediación.');
        }
    }
}
