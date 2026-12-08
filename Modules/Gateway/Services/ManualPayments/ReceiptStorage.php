<?php

namespace Modules\Gateway\Services\ManualPayments;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Valida y guarda los comprobantes de los pagos manuales.
 *
 * Acepta JPG, JPEG, PNG, WEBP y PDF comprobando el tipo MIME real del contenido (no la extensión
 * ni el nombre que envía el cliente). Los archivos se guardan con nombre aleatorio en el disco
 * `comprobantes_privados`; su descarga la controla la ruta administrativa del sistema.
 */
class ReceiptStorage
{
    public const DISK = 'comprobantes_privados';
    // bookings.attachment es varchar(191): tres nombres aleatorios en JSON caben con margen; cuatro no.
    public const MAX_FILES = 3;
    public const MAX_KILOBYTES = 5120;
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    /**
     * Reglas de validación del campo de comprobantes.
     *
     * @param string $field Nombre del campo del formulario
     * @return array
     */
    public static function rules(string $field = 'attachment'): array
    {
        return [
            $field => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            $field . '.*' => [
                'required',
                'file',
                'max:' . self::MAX_KILOBYTES,
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:' . implode(',', self::ALLOWED_MIMES),
            ],
        ];
    }

    /**
     * Guarda los archivos con nombre aleatorio y devuelve sus metadatos.
     * Si alguno falla, elimina los ya guardados para no dejar cargas parciales.
     *
     * @param array $files Archivos subidos (UploadedFile)
     * @return array Lista de ['name' => string, 'mime' => string, 'size' => int]
     * @throws Throwable
     */
    public function store(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                if (!$file instanceof UploadedFile || !$file->isValid()) {
                    throw new RuntimeException('Comprobante no válido.');
                }

                $mime = (string) $file->getMimeType();
                if (!in_array($mime, self::ALLOWED_MIMES, true)) {
                    throw new RuntimeException('Tipo de comprobante no permitido.');
                }

                $name = $file->store('', self::DISK);
                if (!is_string($name) || $name === '') {
                    throw new RuntimeException('No se pudo guardar el comprobante.');
                }

                $stored[] = ['name' => $name, 'mime' => $mime, 'size' => (int) $file->getSize()];
            }
        } catch (Throwable $error) {
            $this->delete(array_column($stored, 'name'));
            throw $error;
        }

        return $stored;
    }

    /**
     * Elimina comprobantes guardados por nombre; los fallos se registran sin interrumpir el proceso.
     *
     * @param array $names Nombres de archivo en el disco de comprobantes
     * @return void
     */
    public function delete(array $names): void
    {
        foreach ($names as $name) {
            try {
                Storage::disk(self::DISK)->delete($name);
            } catch (Throwable $error) {
                Log::error('No se pudo retirar un comprobante: ' . $error->getMessage());
            }
        }
    }
}
