<?php

/**
 * Resumen: Middleware "reda.perfil_cliente_admin" (GuardarPerfilClienteAdmin). En el envío del formulario del
 * administrador (POST admin/edit-customer/{id}) guarda los datos del perfil que el controlador original no
 * contempla (género, dónde vive, fecha de nacimiento, descripción, tipo y número de documento; llegan en
 * perfil_cliente[...]). Antes de ejecutar el controlador valida el envío y, si hay errores, vuelve al formulario
 * sin guardar nada. Después, solo si el controlador guardó el cliente con éxito (redirección al listado con
 * mensaje de éxito), guarda estos datos. Así no queda un cambio a medias cuando el controlador rechaza el envío
 * (correo repetido, cliente con reservas, etc.). No aplica el bloqueo de datos de identidad: el administrador
 * puede corregirlos. Cada cambio queda en laravel.log con el administrador, el cliente y los campos (sin valores).
 *
 * @package    Reda\RedaAlojamiento
 * @subpackage Http\Middleware
 * @author     REDA Tech Team
 * @version    1.0.0
 */

namespace Reda\RedaAlojamiento\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Reda\RedaAlojamiento\Services\PerfilClienteAdmin;
use Symfony\Component\HttpFoundation\Response;

class GuardarPerfilClienteAdmin
{
    public const ALIAS = 'reda.perfil_cliente_admin';

    public function __construct(private readonly PerfilClienteAdmin $perfil)
    {
    }

    public function handle(Request $peticion, Closure $siguiente): Response
    {
        $administrador = Auth::guard('admin')->user();
        $clienteId = (int) $peticion->route('id');

        if (!$peticion->isMethod('POST') || !$administrador || $clienteId <= 0 || !$peticion->has('perfil_cliente')
            || !DB::table('users')->where('id', $clienteId)->exists()) {
            return $siguiente($peticion);
        }

        $resultado = $this->perfil->validar($peticion->input('perfil_cliente'));

        if ($resultado['errores'] !== []) {
            return redirect()->back()
                ->with('message', implode(' ', $resultado['errores']))
                ->with('alert-class', 'alert-danger');
        }

        $respuesta = $siguiente($peticion);

        $exito = $respuesta instanceof RedirectResponse
            && str_ends_with(rtrim($respuesta->getTargetUrl(), '/'), 'admin/customers')
            && $peticion->session()->get('alert-class') === 'alert-success';

        if (!$exito || $resultado['datos'] === []) {
            return $respuesta;
        }

        try {
            $modificados = $this->perfil->guardar($clienteId, $resultado['datos']);

            if ($modificados !== []) {
                Log::info('Perfil de cliente corregido por un administrador.', [
                    'administrador_id' => (int) $administrador->getAuthIdentifier(),
                    'cliente_id'       => $clienteId,
                    'campos'           => $modificados,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('No se pudieron guardar los datos de perfil de un cliente desde el panel: ' . $e->getMessage(), [
                'cliente_id' => $clienteId,
            ]);

            return redirect('admin/customers')
                ->with('message', __('Se guardó el cliente, pero no se pudieron guardar los datos adicionales del perfil. Inténtalo de nuevo.'))
                ->with('alert-class', 'alert-danger');
        }

        return $respuesta;
    }
}
