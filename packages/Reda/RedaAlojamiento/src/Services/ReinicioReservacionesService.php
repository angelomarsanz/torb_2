<?php

/**
 * Reinicia datos de alojamiento durante la transacción del reinicio de mediaciones.
 * Conserva propiedades y negocios; encola los comprobantes para su eliminación.
 */

namespace Reda\RedaAlojamiento\Services;

use DirectoryIterator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ReinicioReservacionesService
{
    /**
     * Elimina reservas y consultas, sus conversaciones y reseñas, y reinicia pagos y disponibilidad.
     * Debe ejecutarse dentro de la transacción y el bloqueo de ReinicioMediacionesService.
     */
    public function reiniciar(ReinicioMediacionesService $mediaciones): array
    {
        if (Schema::hasTable('payment_logs')) {
            throw new RuntimeException('Existe una tabla de registros de pago no revisada; se requiere analizar su estructura antes de reiniciar.');
        }
        $nombres = [];
        foreach (DB::table('bookings')->lockForUpdate()->get(['attachment']) as $reserva) {
            $this->agregarComprobantes($nombres, $reserva->attachment);
        }
        foreach (DB::table('mensajes_pagos')->lockForUpdate()->get(['comprobantes']) as $pago) {
            $this->agregarComprobantes($nombres, $pago->comprobantes);
        }
        $this->agregarComprobantesHuerfanos($nombres);
        foreach (array_keys($nombres) as $nombre) {
            $mediaciones->encolarComprobante((string) $nombre);
        }

        $mensajes = DB::table('messages')->where(function ($consulta) {
            $consulta->whereNotNull('booking_id')->orWhereNotNull('property_id');
        });
        DB::table('reda_mensajes_metadata')->whereIn('message_id', (clone $mensajes)->select('id'))->delete();
        $conversaciones = $mensajes->delete();
        DB::table('mensajes_pagos')->delete();
        DB::table('booking_details')->delete();
        DB::table('reserva_huespedes')->delete();
        DB::table('bank_dates')->delete();
        $resenas = DB::table('reviews')->whereNotNull('booking_id')->delete();
        DB::table('payout_penalties')->delete();
        DB::table('withdrawals')->delete();
        DB::table('penalty')->delete();
        DB::table('payouts')->delete();
        $billeteras = DB::table('wallets')->update(['balance' => 0]);
        $fechas = DB::table('property_dates')->where('status', 'Not available')->delete();
        $reservas = DB::table('bookings')->delete();

        return [
            'reservas' => $reservas,
            'mensajes' => $conversaciones,
            'resenas' => $resenas,
            'billeteras' => $billeteras,
            'fechas' => $fechas,
            'comprobantes' => count($nombres),
        ];
    }

    /** Evita eliminar un comprobante que vuelva a estar referenciado tras un reinicio anterior. */
    public function comprobanteEnUso(string $nombre): bool
    {
        $nombres = [];
        foreach (DB::table('bookings')->get(['attachment']) as $reserva) {
            $this->agregarComprobantes($nombres, $reserva->attachment);
        }
        foreach (DB::table('mensajes_pagos')->get(['comprobantes']) as $pago) {
            $this->agregarComprobantes($nombres, $pago->comprobantes);
        }
        return isset($nombres[$nombre]);
    }

    /** Extrae nombres históricos individuales o listas JSON, rechazando datos malformados. */
    private function agregarComprobantes(array &$nombres, ?string $valor): void
    {
        if ($valor === null || $valor === '') {
            return;
        }
        $archivos = str_starts_with(ltrim($valor), '[')
            ? json_decode($valor, true, 512, JSON_THROW_ON_ERROR)
            : [$valor];
        if (!is_array($archivos) || !array_is_list($archivos)) {
            throw new RuntimeException('La lista de comprobantes de pago no es válida.');
        }
        foreach ($archivos as $nombre) {
            if (!is_string($nombre) || $nombre === '') {
                throw new RuntimeException('Un nombre de comprobante de pago no es válido.');
            }
            $nombres[$nombre] = true;
        }
    }

    /** Incluye archivos huérfanos con el patrón generado por el cargador de comprobantes. */
    private function agregarComprobantesHuerfanos(array &$nombres): void
    {
        $directorio = rtrim(public_path(), DIRECTORY_SEPARATOR);
        foreach (['uploads', 'booking'] as $parte) {
            if (is_link($directorio)) {
                throw new RuntimeException('El directorio de comprobantes contiene un enlace simbólico.');
            }
            $directorio .= DIRECTORY_SEPARATOR . $parte;
            if (is_link($directorio)) {
                throw new RuntimeException('El directorio de comprobantes contiene un enlace simbólico.');
            }
        }
        if (!file_exists($directorio)) {
            return;
        }
        if (!is_dir($directorio) || !is_readable($directorio) || !is_executable($directorio)) {
            throw new RuntimeException('No se puede inspeccionar el directorio de comprobantes.');
        }
        foreach (new DirectoryIterator($directorio) as $archivo) {
            if (($archivo->isFile() || $archivo->isLink())
                && preg_match('/^[0-9]+_.+$/sD', $archivo->getFilename())) {
                $nombres[$archivo->getFilename()] = true;
            }
        }
    }
}
