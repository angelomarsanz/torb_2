<?php

/**
 * Resumen: Decide qué datos del perfil de un usuario quedan bloqueados porque su identidad está verificada
 * (KYC manual o Didit). Es la única fuente de esa regla: la consulta el middleware ProtegerDatosIdentidadKyc
 * (que la hace cumplir en el servidor) y la vista del perfil (que solo la usa para bloquear los controles).
 *
 * Campos protegidos:
 *  - 'nombres': nombre y apellido (users.first_name y users.last_name).
 *  - 'documento': tipo y número de documento (user_details.tipo_documento_identidad y numero_documento_identidad).
 *    Como la fecha de nacimiento, solo se protege si ya hay un tipo y un número válidos guardados.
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
    public const CAMPO_DOCUMENTO = 'documento';

    /** Campos de user_details donde el perfil guarda el documento (se envían como details[...]). */
    public const DETALLE_TIPO = 'tipo_documento_identidad';
    public const DETALLE_NUMERO = 'numero_documento_identidad';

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

        if ($this->documentoGuardado($usuarioId) !== null) {
            $campos[] = self::CAMPO_DOCUMENTO;
        }

        return $campos;
    }

    /**
     * Opciones del desplegable «Tipo de documento»: clave => etiqueta (traducida).
     *
     * @return array<string, string>
     */
    public function tiposDocumento(): array
    {
        $tipos = [];

        foreach ((array) config('kyc.tipos_documento_perfil', []) as $clave => $tipo) {
            $tipos[(string) $clave] = __($tipo['etiqueta']);
        }

        return $tipos;
    }

    /**
     * Datos para dibujar los campos de documento en el perfil: opciones del desplegable y valores guardados.
     *
     * @return array{tipos: array<int, array{clave: string, etiqueta: string}>, tipo: string, numero: string}
     */
    public function datosParaPerfil(int $usuarioId): array
    {
        $valores = UserDetails::where('user_id', $usuarioId)
            ->whereIn('field', [self::DETALLE_TIPO, self::DETALLE_NUMERO])
            ->pluck('value', 'field');
        $tipos = [];

        foreach ($this->tiposDocumento() as $clave => $etiqueta) {
            $tipos[] = ['clave' => $clave, 'etiqueta' => $etiqueta];
        }

        return [
            'tipos'  => $tipos,
            'tipo'   => (string) ($valores[self::DETALLE_TIPO] ?? ''),
            'numero' => (string) ($valores[self::DETALLE_NUMERO] ?? ''),
        ];
    }

    /**
     * Documento guardado en el perfil como ['tipo' => clave, 'numero' => texto], o null si falta alguno
     * de los dos o no es válido.
     *
     * @return array{tipo: string, numero: string}|null
     */
    public function documentoGuardado(int $usuarioId): ?array
    {
        $valores = UserDetails::where('user_id', $usuarioId)
            ->whereIn('field', [self::DETALLE_TIPO, self::DETALLE_NUMERO])
            ->pluck('value', 'field');

        $tipo = (string) ($valores[self::DETALLE_TIPO] ?? '');
        $numero = (string) ($valores[self::DETALLE_NUMERO] ?? '');

        if ($this->errorDocumento($tipo, $numero) !== null || $tipo === '' || $numero === '') {
            return null;
        }

        return ['tipo' => $tipo, 'numero' => $numero];
    }

    /**
     * Valida el par tipo/número de documento del perfil. Ambos vacíos es válido (no se informó documento).
     * Devuelve null si es válido o el texto del error.
     */
    public function errorDocumento(string $tipo, string $numero): ?string
    {
        if ($tipo === '' && $numero === '') {
            return null;
        }

        if ($tipo === '' || $numero === '') {
            return __('Indica el tipo y el número de documento.');
        }

        if (!array_key_exists($tipo, (array) config('kyc.tipos_documento_perfil', []))) {
            return __('El tipo de documento no es válido.');
        }

        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\-\.\s]*$/', $numero) || strlen($numero) > 30) {
            return __('El número de documento solo puede tener letras, números y guiones (por ejemplo E-123456789).');
        }

        $sinSeparadores = strlen(preg_replace('/[^A-Za-z0-9]/', '', $numero));

        if ($sinSeparadores < 4 || $sinSeparadores > 20) {
            return __('El número de documento no es válido.');
        }

        return null;
    }

    /**
     * Número de documento como se guarda: sin espacios sobrantes y en mayúsculas (e-123 => E-123).
     */
    public function normalizarNumero(string $numero): string
    {
        return strtoupper(trim(preg_replace('/\s+/', ' ', $numero)));
    }

    /**
     * Datos del perfil que se precargan en el formulario de verificación manual (tipo y número), ya traducidos
     * al tipo de documento del KYC. Vacío si no hay documento o su tipo no equivale a ninguno del KYC (Rif).
     *
     * @return array{tipo_documento?: string, numero_documento?: string}
     */
    public function datosParaKycManual(int $usuarioId): array
    {
        $documento = $this->documentoGuardado($usuarioId);
        $tipoKyc = $documento ? config('kyc.tipos_documento_perfil.' . $documento['tipo'] . '.tipo_kyc') : null;

        if (!$tipoKyc || !array_key_exists($tipoKyc, (array) config('kyc.tipos_documento', []))) {
            return [];
        }

        return ['tipo_documento' => $tipoKyc, 'numero_documento' => $documento['numero']];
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
