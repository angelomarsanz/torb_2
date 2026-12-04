<?php

/** Sirve comprobantes por una ruta para administradores autorizados; los archivos pueden tener URL pública. */
namespace Reda\RedaAlojamiento\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use Illuminate\Support\Facades\Storage;

class ComprobantePagoController extends Controller
{
    /** Entrega un comprobante mediante la ruta administrativa autorizada. */
    public function mostrar(int $reserva, int $indice)
    {
        $valor = Bookings::findOrFail($reserva)->getRawOriginal('attachment');
        $nombres = $valor && str_starts_with(ltrim($valor), '[')
            ? json_decode($valor, true, 512, JSON_THROW_ON_ERROR)
            : ($valor ? [$valor] : []);
        abort_unless(is_array($nombres) && array_is_list($nombres), 404);
        $nombre = $nombres[$indice] ?? null;
        abort_unless(is_string($nombre) && $nombre !== '' && $nombre !== '.' && $nombre !== '..'
            && !str_contains($nombre, '/') && !str_contains($nombre, '\\')
            && !preg_match('/[\\x00-\\x1f\\x7f]/', $nombre), 404);
        $disco = Storage::disk('comprobantes_privados');
        $cabeceras = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
        if ($disco->exists($nombre)) {
            return $disco->response($nombre, null, $cabeceras);
        }
        $directorio = realpath(public_path('uploads/booking'));
        $archivo = $directorio ? realpath($directorio . DIRECTORY_SEPARATOR . $nombre) : false;
        abort_unless($archivo && str_starts_with($archivo, $directorio . DIRECTORY_SEPARATOR) && is_file($archivo), 404);
        return response()->file($archivo, $cabeceras);
    }
}
