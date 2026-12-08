<?php

namespace Modules\Gateway\Services\ManualPayments;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Gestiona las imágenes que el administrador carga en la configuración de un medio de pago manual
 * (QR, logo): reemplazo, conservación y eliminación, siempre con nombre aleatorio y dentro de una
 * única carpeta de public/. La validación del archivo (tipo y tamaño) la hace el controlador del addon.
 */
class AdminImageStorage
{
    private string $folder;

    /**
     * @param string $folder Carpeta relativa a public/ (por ejemplo 'uploads/pagomovil')
     */
    public function __construct(string $folder)
    {
        $this->folder = trim($folder, '/');
    }

    /**
     * Decide el nombre de archivo final de una imagen: la conserva, la reemplaza o la elimina.
     *
     * @param Request $request Petición ya validada
     * @param string $field Campo de archivo del formulario
     * @param string $removeField Casilla de eliminación
     * @param string|null $current Nombre de archivo actual
     * @return string|null
     */
    public function resolve(Request $request, string $field, string $removeField, ?string $current): ?string
    {
        if ($request->hasFile($field)) {
            $file = $request->file($field);
            $name = Str::random(40) . '.' . $file->guessExtension();
            $file->move(public_path($this->folder), $name);
            $this->delete($current);

            return $name;
        }

        if ($request->boolean($removeField)) {
            $this->delete($current);

            return null;
        }

        return $current;
    }

    /**
     * Elimina una imagen previa de la carpeta del medio sin permitir salir de ella.
     *
     * @param string|null $name Nombre de archivo guardado
     * @return void
     */
    public function delete(?string $name): void
    {
        if (!$name || $name !== basename($name)) {
            return;
        }

        $path = public_path($this->folder . '/' . $name);
        if (File::isFile($path)) {
            File::delete($path);
        }
    }

    /**
     * URL pública de una imagen si el archivo existe; null en caso contrario (evita imágenes rotas).
     *
     * @param string|null $name Nombre de archivo guardado
     * @return string|null
     */
    public function url(?string $name): ?string
    {
        if (!$name || $name !== basename($name) || !is_file(public_path($this->folder . '/' . $name))) {
            return null;
        }

        return url('public/' . $this->folder . '/' . $name);
    }
}
