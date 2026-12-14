<?php

/**
 * Resumen: Decide qué datos del perfil de un usuario quedan bloqueados porque su identidad está verificada
 * (KYC manual o Didit). Es la única fuente de esa regla: la consulta el middleware ProtegerDatosIdentidadKyc
 * (que la hace cumplir en el servidor) y la vista del perfil (que solo la usa para bloquear los controles).
 *
 * Campos protegidos:
 *  - 'nombres': nombre y apellido (users.first_name y users.last_name).
 *  - 'fecha_nacimiento': user_details.date_of_birth. Solo se protege si ya existe una fecha guardada; si el
 *    usuario verificado no tiene ninguna, puede registrarla una vez (de lo contrario no podría guardar su perfil,
 *    porque la fecha es obligatoria).
 *
 * El administrador no se ve afectado: edita los datos desde el panel administrativo, que no usa este servicio.
 * Se desactiva con KYC_BLOQUEAR_DATOS_IDENTIDAD=false (config kyc.bloquear_datos_identidad).
 *
 * @package    Reda\RedaAlojamiento
 * @subpackage Services\Kyc
 * @author     REDA Tech Team
 * @version    1.0.0
 */

namespace Reda\RedaAlojamiento\Services\Kyc;

use App\Models\UserDetails;

class DatosIdentidadKyc
{
    public const CAMPO_NOMBRES = 'nombres';
    public const CAMPO_FECHA_NACIMIENTO = 'fecha_nacimiento';

    public function __construct(private readonly KycService $kyc)
    {
    }

    /**
     * Indica si la protección de datos de identidad está activa.
     */
    public function habilitado(): bool
    {
        return (bool) config('kyc.bloquear_datos_identidad', true);
    }

    /**
     * Campos del perfil que el usuario no puede modificar. Vacío si no está verificado o la protección está apagada.
     *
     * @return array<int, string>
     */
    public function camposBloqueados(?int $usuarioId): array
    {
        if (!$usuarioId || !$this->habilitado() || !$this->kyc->estaVerificado($usuarioId)) {
            return [];
        }

        $campos = [self::CAMPO_NOMBRES];

        if ($this->fechaNacimientoGuardada($usuarioId) !== null) {
            $campos[] = self::CAMPO_FECHA_NACIMIENTO;
        }

        return $campos;
    }

    /**
     * Fecha de nacimiento guardada en el perfil como [año, mes, día] (enteros), o null si no hay una válida.
     * El perfil la guarda como "año-mes-día" sin ceros a la izquierda.
     *
     * @return array{0: int, 1: int, 2: int}|null
     */
    public function fechaNacimientoGuardada(int $usuarioId): ?array
    {
        $valor = UserDetails::where('user_id', $usuarioId)->where('field', 'date_of_birth')->value('value');

        if (!is_string($valor) || !preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($valor), $partes)) {
            return null;
        }

        [$anio, $mes, $dia] = [(int) $partes[1], (int) $partes[2], (int) $partes[3]];

        return checkdate($mes, $dia, $anio) ? [$anio, $mes, $dia] : null;
    }
}
