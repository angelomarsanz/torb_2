<?php

/** Prueba solicitudes y respuestas privadas de mediación con SQLite aislado. */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Reda\RedaAlojamiento\Http\Controllers\Disputa\InformacionAdicionalController;
use Reda\RedaAlojamiento\Models\PlantillaTexto;
use Reda\RedaAlojamiento\Services\PlantillasTextoService;
use Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService;
use RuntimeException;
use Tests\TestCase;

class AdjuntosSolicitudInformacionTest extends TestCase
{
    /** Prepara únicamente tablas mínimas en una base SQLite en memoria. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }

        $tablas = [
            'role_admin' => ['admin_id', 'role_id'],
            'plantillas_textos' => ['contexto', 'nombre', 'contenido', 'orden'],
            'bookings' => ['property_id', 'host_id', 'deleted_at'],
            'admin' => ['email', 'username'],
            'users' => ['email', 'first_name', 'last_name', 'deleted_at'],
            'disputas' => ['booking_id', 'estado', 'paso_actual', 'id_usuario_agente_asignado', 'id_usuario_turista', 'id_usuario_anfitrion', 'id_usuario_inicial', 'documentos_turista'],
            'solicitudes_informacion_mediacion' => ['disputa_id', 'agente_id', 'solicitud', 'vence_en'],
            'archivos_informacion_mediacion' => ['solicitud_id', 'usuario_id', 'respuesta_id', 'tipo', 'ruta', 'nombre', 'mime'],
            'respuestas_informacion_mediacion' => ['solicitud_id', 'usuario_id', 'respuesta'],
            'eventos_mediacion' => ['disputa_id', 'actor_tipo', 'actor_id', 'accion', 'datos'],
            'alertas_admin' => ['admin_id', 'titulo', 'mensaje', 'tipo', 'disputa_id', 'user_id', 'leido'],
            'destinatarios_informacion_mediacion' => ['solicitud_id', 'usuario_id', 'mensaje_id'],
            'correos_informacion_mediacion' => ['solicitud_id', 'destinatario_id', 'usuario_origen_id', 'tipo', 'estado', 'detalle'],
            'messages' => ['property_id', 'booking_id', 'sender_id', 'receiver_id', 'message', 'type_id', 'read', 'deleted_at'],
            'reda_mensajes_metadata' => ['message_id', 'sender_type'],
            'mensajes_de_mediacion' => ['mensaje_id'],
        ];
        foreach ($tablas as $nombre => $columnas) {
            Schema::create($nombre, function (Blueprint $tabla) use ($columnas) {
                $tabla->increments('id');
                foreach ($columnas as $columna) {
                    $tabla->text($columna)->nullable();
                }
                $tabla->timestamps();
            });
        }

        Storage::fake('local');
        Mail::fake();
        $admin = new Admin();
        $admin->id = 5;
        Auth::guard('admin')->setUser($admin);
        DB::table('role_admin')->insert(['admin_id' => 5, 'role_id' => 2]);
        DB::table('admin')->insert(['id' => 5, 'email' => 'agente@example.test', 'username' => 'agente']);
        DB::table('bookings')->insert(['id' => 1, 'property_id' => 7, 'host_id' => 2]);
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'turista@example.test', 'first_name' => null],
            ['id' => 2, 'email' => 'anfitrion@example.test', 'first_name' => 'Ana'],
        ]);
        DB::table('disputas')->insert([
            'id' => 1, 'booking_id' => 1, 'estado' => 'En revisión', 'paso_actual' => 'En revisión',
            'id_usuario_agente_asignado' => 5, 'id_usuario_turista' => 1,
            'id_usuario_anfitrion' => 2, 'id_usuario_inicial' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Construye la petición del formulario sin usar la base de datos del servidor. */
    private function crearSolicitud(array $archivos = []): \Illuminate\Http\JsonResponse
    {
        $peticion = Request::create('/', 'POST', [
            'disputa_id' => 1, 'destino' => 'ambos', 'solicitud' => 'Envíe los documentos.', 'horas' => 24,
        ], [], $archivos);

        return (new InformacionAdicionalController())->crear($peticion);
    }

    /** El agente asignado recibe únicamente las plantillas de solicitud. */
    public function test_agente_asignado_puede_consultar_plantillas_de_solicitud(): void
    {
        DB::table('plantillas_textos')->insert([
            ['contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Documentos', 'contenido' => '<p>{anfitrion}, envíe<br>documentos</p>', 'orden' => 1],
            ['contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Sin fecha', 'contenido' => '{llegada}', 'orden' => 2],
            ['contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Chat', 'contenido' => 'No mostrar', 'orden' => 1],
        ]);
        $respuesta = (new InformacionAdicionalController())->plantillas(1, new PlantillasTextoService());
        $this->assertSame(200, $respuesta->getStatusCode());
        $datos = $respuesta->getData(true);
        $this->assertTrue($datos['success']);
        $this->assertCount(1, $datos['respuesta']);
        $this->assertSame("Ana, envíe\ndocumentos", $datos['respuesta'][0]['texto']);
    }

    /** Ni otro agente ni un administrador general ajeno a la asignación acceden a las plantillas. */
    public function test_plantillas_requieren_agente_asignado_incluso_para_administrador_general(): void
    {
        $otroAdmin = new Admin();
        $otroAdmin->id = 6;
        Auth::guard('admin')->setUser($otroAdmin);
        DB::table('role_admin')->insert(['admin_id' => 6, 'role_id' => 1]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new InformacionAdicionalController())->plantillas(1, new PlantillasTextoService());
    }

    /** La asignación no sustituye el requisito de rol autorizado. */
    public function test_plantillas_requieren_rol_autorizado(): void
    {
        DB::table('role_admin')->where('admin_id', 5)->delete();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new InformacionAdicionalController())->plantillas(1, new PlantillasTextoService());
    }

    /** Guarda y expone cada adjunto de la misma solicitud a ambos destinatarios. */
    public function test_guarda_varios_archivos_en_una_solicitud(): void
    {
        $respuesta = $this->crearSolicitud(['archivos' => [
            UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg'),
            UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'),
        ]]);
        $this->assertSame(200, $respuesta->getStatusCode());
        $archivos = DB::table('archivos_informacion_mediacion')->orderBy('id')->get();
        $this->assertCount(2, $archivos);
        $this->assertSame(['foto.jpg', 'documento.pdf'], $archivos->pluck('nombre')->all());
        $this->assertSame(1, DB::table('solicitudes_informacion_mediacion')->count());
        $this->assertSame(2, DB::table('destinatarios_informacion_mediacion')->count());
        foreach ($archivos as $archivo) {
            Storage::disk('local')->assertExists($archivo->ruta);
        }
    }

    /** Rechaza exceso, formatos inválidos y campos antiguos y nuevos simultáneos antes de guardar. */
    public function test_rechaza_adjuntos_invalidos_sin_crear_solicitud(): void
    {
        $seis = [];
        for ($indice = 0; $indice < 6; $indice++) {
            $seis[] = UploadedFile::fake()->create("documento{$indice}.pdf", 1, 'application/pdf');
        }
        $this->assertSame(422, $this->crearSolicitud(['archivos' => $seis])->getStatusCode());
        $this->assertSame(422, $this->crearSolicitud(['archivos' => [
            UploadedFile::fake()->create('archivo.txt', 1, 'text/plain'),
        ]])->getStatusCode());
        $this->assertSame(422, $this->crearSolicitud(['archivos' => [
            UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf'),
        ]])->getStatusCode());
        $this->assertSame(422, $this->crearSolicitud([
            'archivo' => UploadedFile::fake()->create('anterior.pdf', 1, 'application/pdf'),
            'archivos' => [UploadedFile::fake()->create('nuevo.pdf', 1, 'application/pdf')],
        ])->getStatusCode());
        $this->assertSame(0, DB::table('solicitudes_informacion_mediacion')->count());
    }

    /** El campo singular anterior continúa guardándose. */
    public function test_admite_el_campo_singular_anterior(): void
    {
        $respuesta = $this->crearSolicitud(['archivo' => UploadedFile::fake()->create('anterior.pdf', 1, 'application/pdf')]);
        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame('anterior.pdf', DB::table('archivos_informacion_mediacion')->value('nombre'));
    }

    /** La solicitud sigue siendo válida sin archivos complementarios. */
    public function test_admite_solicitud_sin_adjuntos(): void
    {
        $this->assertSame(200, $this->crearSolicitud()->getStatusCode());
        $this->assertSame(0, DB::table('archivos_informacion_mediacion')->count());
    }

    /** Si falla la transacción, retira todos los archivos escritos y no guarda la solicitud. */
    public function test_elimina_los_archivos_si_falla_la_transaccion(): void
    {
        DB::table('users')->where('id', 2)->delete();
        $respuesta = $this->crearSolicitud(['archivos' => [
            UploadedFile::fake()->create('uno.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('dos.pdf', 1, 'application/pdf'),
        ]]);
        $this->assertSame(500, $respuesta->getStatusCode());
        $this->assertSame(0, DB::table('solicitudes_informacion_mediacion')->count());
        $this->assertSame(0, DB::table('archivos_informacion_mediacion')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('reda/mediaciones/informacion'));
    }

    /** Mantiene respuestas separadas y relaciona únicamente sus propios adjuntos. */
    public function test_guarda_respuestas_de_texto_archivos_y_ambos(): void
    {
        $this->assertSame(200, $this->crearSolicitud()->getStatusCode());
        Auth::guard('users')->setUser(User::findOrFail(1));
        $controlador = new InformacionAdicionalController();
        $this->assertSame(200, $controlador->cargar(Request::create('/', 'POST', ['respuesta' => '0']), 1)->getStatusCode());
        $this->assertSame(200, $controlador->cargar(Request::create('/', 'POST', [], [], ['archivos' => [
            UploadedFile::fake()->create('uno.pdf', 1, 'application/pdf'),
        ]]), 1)->getStatusCode());
        $this->assertSame(200, $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Detalle'], [], ['archivos' => [
            UploadedFile::fake()->create('dos.pdf', 1, 'application/pdf'),
        ]]), 1)->getStatusCode());
        $respuestas = DB::table('respuestas_informacion_mediacion')->orderBy('id')->get();
        $this->assertCount(3, $respuestas);
        $this->assertSame('0', $respuestas[0]->respuesta);
        $this->assertNull($respuestas[1]->respuesta);
        $this->assertSame('Detalle', $respuestas[2]->respuesta);
        $this->assertEquals([$respuestas[1]->id, $respuestas[2]->id], DB::table('archivos_informacion_mediacion')->orderBy('id')->pluck('respuesta_id')->all());
        $this->assertSame(3, DB::table('alertas_admin')->count());
    }

    /** Rechaza respuestas vacías, destinatarios ajenos y solicitudes vencidas sin guardar datos. */
    public function test_rechaza_respuestas_vacias_no_autorizadas_o_vencidas(): void
    {
        $this->crearSolicitud();
        $controlador = new InformacionAdicionalController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $this->assertSame(422, $controlador->cargar(Request::create('/', 'POST', ['respuesta' => '  ']), 1)->getStatusCode());
        DB::table('destinatarios_informacion_mediacion')->where('usuario_id', 1)->delete();
        $this->assertSame(403, $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Hola']), 1)->getStatusCode());
        Auth::guard('users')->setUser(User::findOrFail(2));
        DB::table('solicitudes_informacion_mediacion')->where('id', 1)->update(['vence_en' => now()->subHour()]);
        $this->assertSame(410, $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Hola']), 1)->getStatusCode());
        $this->assertSame(0, DB::table('respuestas_informacion_mediacion')->count());
    }

    /** Revierte tanto la respuesta como el archivo físico si falla el registro de la alerta. */
    public function test_revierte_respuesta_y_archivos_si_falla_el_aviso(): void
    {
        $this->crearSolicitud();
        Auth::guard('users')->setUser(User::findOrFail(1));
        Schema::drop('alertas_admin');
        $respuesta = (new InformacionAdicionalController())->cargar(Request::create('/', 'POST', ['respuesta' => 'Detalle'], [], [
            'archivos' => [UploadedFile::fake()->create('uno.pdf', 1, 'application/pdf')],
        ]), 1);
        $this->assertSame(500, $respuesta->getStatusCode());
        $this->assertSame(0, DB::table('respuestas_informacion_mediacion')->count());
        $this->assertSame(0, DB::table('archivos_informacion_mediacion')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('reda/mediaciones/informacion'));
    }

    /** El otro destinatario no puede descargar un archivo privado de respuesta. */
    public function test_un_destinatario_no_puede_abrir_archivos_de_otro(): void
    {
        $this->crearSolicitud();
        $controlador = new InformacionAdicionalController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $this->assertSame(200, $controlador->cargar(Request::create('/', 'POST', [], [], [
            'archivos' => [UploadedFile::fake()->create('uno.pdf', 1, 'application/pdf')],
        ]), 1)->getStatusCode());
        Auth::guard('users')->setUser(User::findOrFail(2));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controlador->archivo(1);
    }

    /** Los chats solo incluyen las respuestas y adjuntos propios incluso con una solicitud compartida. */
    public function test_contenido_privado_del_chat_se_separa_por_destinatario_y_mediacion(): void
    {
        $this->crearSolicitud(['archivos' => [UploadedFile::fake()->create('comun.pdf', 1, 'application/pdf')]]);
        $controlador = new InformacionAdicionalController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => '<b>Huésped</b>'], [], [
            'archivos' => [UploadedFile::fake()->create('huesped.pdf', 1, 'application/pdf')],
        ]), 1);
        $controlador->cargar(Request::create('/', 'POST', [], [], [
            'archivos' => [UploadedFile::fake()->create('solo_archivo.pdf', 1, 'application/pdf')],
        ]), 1);
        Auth::guard('users')->setUser(User::findOrFail(2));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Anfitrión'], [], [
            'archivos' => [UploadedFile::fake()->create('anfitrion.pdf', 1, 'application/pdf')],
        ]), 1);
        DB::table('solicitudes_informacion_mediacion')->where('id', 1)->update(['vence_en' => now()->subMinute()]);

        $servicio = new EstadoSolicitudInformacionService();
        $mensajes = DB::table('messages')->orderBy('id')->get();
        $servicio->adjuntar($mensajes, 1);
        $mensajeHuesped = $mensajes->firstWhere('receiver_id', 1);
        $mensajeAnfitrion = $mensajes->firstWhere('receiver_id', 2);
        $html = $mensajeHuesped->informacion_privada_html;
        $this->assertStringContainsString('&lt;b&gt;Huésped&lt;/b&gt;', $html);
        $this->assertStringContainsString('comun.pdf', $html);
        $this->assertStringContainsString('huesped.pdf', $html);
        $this->assertStringContainsString('solo_archivo.pdf', $html);
        $this->assertStringNotContainsString('Anfitrión', $html);
        $this->assertStringNotContainsString('anfitrion.pdf', $html);
        $this->assertFalse(property_exists($mensajeAnfitrion, 'informacion_privada_html'));
        $this->assertFalse(property_exists($mensajeHuesped, 'solicitud_informacion_id'));

        $mensajesAnfitrion = DB::table('messages')->orderBy('id')->get();
        $servicio->adjuntar($mensajesAnfitrion, 2);
        $htmlAnfitrion = $mensajesAnfitrion->firstWhere('receiver_id', 2)->informacion_privada_html;
        $this->assertStringContainsString('Anfitrión', $htmlAnfitrion);
        $this->assertStringContainsString('anfitrion.pdf', $htmlAnfitrion);
        $this->assertStringNotContainsString('huesped.pdf', $htmlAnfitrion);
        $this->assertStringNotContainsString('solo_archivo.pdf', $htmlAnfitrion);
        $this->assertStringNotContainsString('Huésped', $htmlAnfitrion);

        $mensajesAdmin = DB::table('messages')->orderBy('id')->get();
        $servicio->adjuntarContenido($mensajesAdmin, null, 1);
        $this->assertStringContainsString('huesped.pdf', $mensajesAdmin->firstWhere('receiver_id', 1)->informacion_privada_html);
        $this->assertStringNotContainsString('anfitrion.pdf', $mensajesAdmin->firstWhere('receiver_id', 1)->informacion_privada_html);
        $this->assertStringContainsString('anfitrion.pdf', $mensajesAdmin->firstWhere('receiver_id', 2)->informacion_privada_html);
        $mensajesOtraDisputa = DB::table('messages')->get();
        $servicio->adjuntarContenido($mensajesOtraDisputa, null, 999);
        $this->assertFalse(property_exists($mensajesOtraDisputa->first(), 'informacion_privada_html'));
    }

    /** El filtro de destinatarios funciona incluso sin metadatos de administrador. */
    public function test_filtro_del_chat_excluye_solicitudes_ajenas_sin_metadata(): void
    {
        $this->crearSolicitud();
        DB::table('reda_mensajes_metadata')->delete();
        $mensajes = \App\Models\Messages::query()
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, 1))
            ->get();
        $this->assertCount(1, $mensajes);
        $this->assertEquals(1, $mensajes->first()->receiver_id);
    }

    /** Cada participante consulta solo sus propias respuestas; el agente ve el historial paginado. */
    public function test_historial_privado_y_paginado(): void
    {
        $this->crearSolicitud();
        $controlador = new InformacionAdicionalController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Primera']), 1);
        Auth::guard('users')->setUser(User::findOrFail(2));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Privada']), 1);
        $datos = $controlador->consultar(Request::create('/', 'GET'), 1)->getData(true)['respuesta'];
        $this->assertCount(1, $datos['respuestas']);
        $this->assertSame('Privada', $datos['respuestas'][0]['texto']);
        $historial = $controlador->historial(Request::create('/', 'GET', ['persona' => 'soporte']), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService())->getData(true)['respuesta'];
        $this->assertContains('Privada', array_column($historial['elementos'], 'texto'));
        for ($indice = 0; $indice < 9; $indice++) {
            $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Otra']), 1);
        }
        $historial = $controlador->historial(Request::create('/', 'GET', ['persona' => 'soporte']), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService())->getData(true)['respuesta'];
        $this->assertCount(10, $historial['elementos']);
        $this->assertGreaterThanOrEqual(2, $historial['ultima_pagina']);
    }

    /** Un agente asignado a otra mediación no puede consultar su historial. */
    public function test_historial_exige_personal_autorizado(): void
    {
        $this->crearSolicitud();
        $otroAdmin = new Admin();
        $otroAdmin->id = 6;
        Auth::guard('admin')->setUser($otroAdmin);
        DB::table('role_admin')->insert(['admin_id' => 6, 'role_id' => 2]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new InformacionAdicionalController())->historial(
            Request::create('/', 'GET'),
            1,
            new \Reda\RedaAlojamiento\Services\HistorialMediacionService()
        );
    }

    /** Separa el historial por participante y conserva solicitud, respuesta y cambios de estado para soporte. */
    public function test_historial_separa_personas_y_audita_cambios_de_estado(): void
    {
        $this->crearSolicitud();
        Auth::guard('users')->setUser(User::findOrFail(1));
        (new InformacionAdicionalController())->cargar(Request::create('/', 'POST', ['respuesta' => 'Mi explicación']), 1);
        DB::table('solicitudes_informacion_mediacion')->where('id', 1)->update(['vence_en' => now()->subMinute()]);

        $disputa = \Reda\RedaAlojamiento\Models\Disputa\Disputa::findOrFail(1);
        $disputa->estado = 'En revisión';
        $disputa->paso_actual = 'En revisión';
        $disputa->save();

        $servicio = new \Reda\RedaAlojamiento\Services\HistorialMediacionService();
        $historialHuesped = $servicio->obtener($disputa, 'huesped', 1);
        $historialAnfitrion = $servicio->obtener($disputa, 'anfitrion', 1);
        $historialSoporte = $servicio->obtener($disputa, 'soporte', 1);

        $this->assertContains('Mi explicación', array_column($historialHuesped['elementos'], 'texto'));
        $this->assertNotContains('Mi explicación', array_column($historialAnfitrion['elementos'], 'texto'));
        $this->assertContains('No hubo respuesta', array_column($historialAnfitrion['elementos'], 'titulo'));
        $this->assertContains('Cambio de estado o paso', array_column($historialSoporte['elementos'], 'titulo'));
        $cambioEstado = array_values(array_filter(
            $historialSoporte['elementos'],
            static fn (array $evento) => $evento['titulo'] === 'Cambio de estado o paso'
        ));
        $this->assertNotEmpty($cambioEstado);
        $this->assertStringContainsString('En revisión → Esperando respuesta', $cambioEstado[0]['texto']);
        $this->assertTrue(DB::table('eventos_mediacion')->where('accion', 'estado_cambiado')->exists());
    }

    /** El historial frontend solo expone texto y archivos del participante autenticado. */
    public function test_historial_propio_excluye_contribuciones_ajenas_y_archivos_de_solicitud(): void
    {
        $this->crearSolicitud(['archivos' => [UploadedFile::fake()->create('soporte.pdf', 1, 'application/pdf')]]);
        $controlador = new InformacionAdicionalController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Respuesta huésped'], [], [
            'archivos' => [UploadedFile::fake()->create('huesped.pdf', 1, 'application/pdf')],
        ]), 1);
        Auth::guard('users')->setUser(User::findOrFail(2));
        $controlador->cargar(Request::create('/', 'POST', ['respuesta' => 'Respuesta anfitrión'], [], [
            'archivos' => [UploadedFile::fake()->create('anfitrion.pdf', 1, 'application/pdf')],
        ]), 1);
        $respuesta = (new \Reda\RedaAlojamiento\Http\Controllers\Disputa\DisputaController())->historialPropio(
            Request::create('/', 'GET'), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService()
        )->getData(true)['respuesta'];
        $contenido = json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('Respuesta anfitrión', $contenido);
        $this->assertStringContainsString('anfitrion.pdf', $contenido);
        $this->assertStringContainsString('/reda/informacion-mediacion/archivo/', $contenido);
        $this->assertStringNotContainsString('Respuesta huésped', $contenido);
        $this->assertStringNotContainsString('huesped.pdf', $contenido);
        $this->assertStringNotContainsString('soporte.pdf', $contenido);
        $this->assertStringNotContainsString('Envíe los documentos.', $contenido);
    }

    /** Una persona ajena no puede consultar el historial del caso. */
    public function test_historial_propio_rechaza_usuario_ajeno(): void
    {
        DB::table('users')->insert(['id' => 3, 'email' => 'ajeno@example.test']);
        Auth::guard('users')->setUser(User::findOrFail(3));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new \Reda\RedaAlojamiento\Http\Controllers\Disputa\DisputaController())->historialPropio(
            Request::create('/', 'GET'), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService()
        );
    }

    /** Incluye los archivos guardados después de registrar la creación de la mediación. */
    public function test_historial_propio_incluye_archivos_iniciales_guardados_tras_crear_caso(): void
    {
        DB::table('eventos_mediacion')->insert([
            'disputa_id' => 1, 'accion' => 'mediacion_creada',
            'datos' => json_encode(['documentos_turista' => null]), 'created_at' => now(),
        ]);
        DB::table('disputas')->where('id', 1)->update([
            'documentos_turista' => json_encode(['public/images/disputas/1/documentos_turista/1/prueba.pdf']),
        ]);
        Auth::guard('users')->setUser(User::findOrFail(1));
        $respuesta = (new \Reda\RedaAlojamiento\Http\Controllers\Disputa\DisputaController())->historialPropio(
            Request::create('/', 'GET'), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService()
        )->getData(true)['respuesta'];
        $this->assertStringContainsString('prueba.pdf', json_encode($respuesta));
    }

    /** Los mensajes de participantes asociados a mediación no se clasifican como soporte. */
    public function test_historial_propio_incluye_mensaje_de_participante_marcado_como_mediacion(): void
    {
        DB::table('messages')->insert([
            'id' => 100, 'booking_id' => 1, 'sender_id' => 1, 'receiver_id' => 2,
            'message' => 'Mi mensaje de mediación', 'created_at' => now(),
        ]);
        DB::table('reda_mensajes_metadata')->insert(['message_id' => 100, 'sender_type' => 'user']);
        DB::table('mensajes_de_mediacion')->insert(['mensaje_id' => 100]);
        Auth::guard('users')->setUser(User::findOrFail(1));
        $respuesta = (new \Reda\RedaAlojamiento\Http\Controllers\Disputa\DisputaController())->historialPropio(
            Request::create('/', 'GET'), 1, new \Reda\RedaAlojamiento\Services\HistorialMediacionService()
        )->getData(true)['respuesta'];
        $this->assertContains('Mi mensaje de mediación', array_column($respuesta['elementos'], 'texto'));
    }

    /** La bandeja identifica respuestas propias y elimina acciones para solicitudes vencidas. */
    public function test_estado_de_solicitud_en_mensaje_depende_de_destinatario_respuesta_y_plazo(): void
    {
        $this->crearSolicitud();
        $idMensaje = DB::table('destinatarios_informacion_mediacion')->where('usuario_id', 1)->value('mensaje_id');
        $mensaje = new \App\Models\Messages();
        $mensaje->id = $idMensaje;
        $mensajes = collect([$mensaje]);
        $servicio = new \Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService();
        $servicio->adjuntar($mensajes, 1);
        $this->assertEquals(1, $mensaje->solicitud_informacion_id);
        $this->assertFalse($mensaje->solicitud_respondida);
        $this->assertGreaterThan(0, $mensaje->solicitud_vigencia_segundos);
        $ajeno = new \App\Models\Messages();
        $ajeno->id = $idMensaje;
        $servicio->adjuntar(collect([$ajeno]), 2);
        $this->assertNull($ajeno->solicitud_informacion_id);
        Auth::guard('users')->setUser(User::findOrFail(1));
        (new InformacionAdicionalController())->cargar(Request::create('/', 'POST', ['respuesta' => 'Detalle']), 1);
        $servicio->adjuntar($mensajes, 1);
        $this->assertTrue($mensaje->solicitud_respondida);
        DB::table('solicitudes_informacion_mediacion')->where('id', 1)->update(['vence_en' => now()->subMinute()]);
        $nuevoMensaje = new \App\Models\Messages();
        $nuevoMensaje->id = $idMensaje;
        $servicio->adjuntar(collect([$nuevoMensaje]), 1);
        $this->assertNull($nuevoMensaje->solicitud_informacion_id);
    }

    /** El chat de mediación entrega la acción solo al destinatario, con respuesta y plazo propios. */
    public function test_chat_de_mediacion_entrega_estado_de_solicitud_privada(): void
    {
        Schema::table('bookings', function (Blueprint $tabla) {
            foreach (['user_id', 'host_id', 'status', 'start_date', 'end_date'] as $columna) {
                $tabla->text($columna)->nullable();
            }
        });
        Schema::table('users', function (Blueprint $tabla) {
            $tabla->text('profile_image')->nullable();
        });
        Schema::create('payouts', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->integer('user_id');
            $tabla->integer('booking_id');
            $tabla->integer('amount');
        });
        DB::table('bookings')->where('id', 1)->update([
            'user_id' => 1, 'host_id' => 2, 'status' => 'Accepted',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'created_at' => now(),
        ]);
        DB::table('payouts')->insert(['user_id' => 2, 'booking_id' => 1, 'amount' => 0]);
        DB::table('solicitudes_informacion_mediacion')->insert([
            'id' => 1, 'disputa_id' => 1, 'solicitud' => 'Solicitud privada', 'vence_en' => now()->addHour(),
        ]);
        foreach ([1 => 100, 2 => 101] as $usuarioId => $mensajeId) {
            DB::table('messages')->insert([
                'id' => $mensajeId, 'property_id' => 7, 'booking_id' => 1, 'sender_id' => 5,
                'receiver_id' => $usuarioId, 'message' => 'Solicitud privada', 'read' => 0, 'created_at' => now(),
            ]);
            DB::table('reda_mensajes_metadata')->insert(['message_id' => $mensajeId, 'sender_type' => 'admin']);
            DB::table('destinatarios_informacion_mediacion')->insert([
                'solicitud_id' => 1, 'usuario_id' => $usuarioId, 'mensaje_id' => $mensajeId,
            ]);
        }

        $controlador = new \Reda\RedaAlojamiento\Http\Controllers\Disputa\MensajeController();
        Auth::guard('users')->setUser(User::findOrFail(1));
        $mensajes = collect($controlador->getMessages(1)->getData(true)['respuesta']['messages'])->keyBy('id');
        $this->assertTrue($mensajes->has(100));
        $this->assertFalse($mensajes->has(101));
        $this->assertEquals(1, $mensajes[100]['solicitud_informacion_id']);
        $this->assertFalse($mensajes[100]['solicitud_respondida']);
        $this->assertGreaterThan(0, $mensajes[100]['solicitud_vigencia_segundos']);

        DB::table('respuestas_informacion_mediacion')->insert(['solicitud_id' => 1, 'usuario_id' => 1, 'respuesta' => 'Respuesta']);
        $mensajes = collect($controlador->getMessages(1)->getData(true)['respuesta']['messages'])->keyBy('id');
        $this->assertTrue($mensajes[100]['solicitud_respondida']);

        Auth::guard('users')->setUser(User::findOrFail(2));
        $mensajes = collect($controlador->getMessages(1)->getData(true)['respuesta']['messages'])->keyBy('id');
        $this->assertFalse($mensajes->has(100));
        $this->assertFalse($mensajes[101]['solicitud_respondida']);
        DB::table('solicitudes_informacion_mediacion')->where('id', 1)->update(['vence_en' => now()->subMinute()]);
        $mensajes = collect($controlador->getMessages(1)->getData(true)['respuesta']['messages'])->keyBy('id');
        $this->assertArrayNotHasKey('solicitud_informacion_id', $mensajes[101]);
    }
}
