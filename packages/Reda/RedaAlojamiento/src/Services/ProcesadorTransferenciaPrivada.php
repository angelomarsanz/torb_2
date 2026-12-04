<?php

/** Guarda comprobantes bancarios en la carpeta habitual y conserva la respuesta de la pasarela original. */

namespace Reda\RedaAlojamiento\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\DirectBankTransfer\Processor\DirectBankTransferProcessor;
use Modules\DirectBankTransfer\Response\DirectBankTransferResponse;
use RuntimeException;
use Throwable;

class ProcesadorTransferenciaPrivada extends DirectBankTransferProcessor
{
    /** Registra los fallos de carga antes de propagarlos al controlador original. */
    public function pay($solicitud)
    {
        try {
            return $this->procesarComprobantes($solicitud);
        } catch (Throwable $error) {
            Log::error('Error al procesar el comprobante: ' . $error->getMessage(), [
                'tipo' => get_class($error),
            ]);
            throw $error;
        }
    }

    /** Guarda las imágenes con nombres aleatorios y limpia cargas parciales si falla. */
    private function procesarComprobantes($solicitud)
    {
        $nombres = [];
        try {
            foreach ($solicitud->file('attachment') as $archivo) {
                $nombre = $archivo->store('', 'comprobantes_privados');
                if (!is_string($nombre) || $nombre === '') {
                    throw new RuntimeException('No se pudo guardar el comprobante.');
                }
                $nombres[] = $nombre;
            }
        } catch (Throwable $error) {
            foreach ($nombres as $nombre) {
                try {
                    Storage::disk('comprobantes_privados')->delete($nombre);
                } catch (Throwable $errorLimpieza) {
                    Log::error('No se pudo retirar un comprobante incompleto: ' . $errorLimpieza->getMessage());
                }
            }
            throw $error;
        }

        return new DirectBankTransferResponse(null, [
            'status' => 'succeeded',
            'amount' => session('amount'),
            'currency' => session('currency'),
            'attachments' => json_encode($nombres, JSON_THROW_ON_ERROR),
            'note' => $solicitud->note,
        ]);
    }
}
