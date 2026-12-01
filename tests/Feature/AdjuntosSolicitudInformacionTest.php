<?php

/** Prueba el almacenamiento y la validación de adjuntos de solicitudes de mediación en SQLite aislado. */

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Reda\RedaAlojamiento\Http\Controllers\Disputa\InformacionAdicionalController;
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
            'bookings' => ['property_id', 'deleted_at'],
            'users' => ['email', 'deleted_at'],
            'disputas' => ['booking_id', 'estado', 'paso_actual', 'id_usuario_agente_asignado', 'id_usuario_turista', 'id_usuario_anfitrion', 'id_usuario_inicial'],
            'solicitudes_informacion_mediacion' => ['disputa_id', 'agente_id', 'solicitud', 'vence_en'],
            'archivos_informacion_mediacion' => ['solicitud_id', 'usuario_id', 'tipo', 'ruta', 'nombre', 'mime'],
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
        DB::table('bookings')->insert(['id' => 1, 'property_id' => 7]);
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'turista@example.test'],
            ['id' => 2, 'email' => 'anfitrion@example.test'],
        ]);
        DB::table('disputas')->insert([
            'id' => 1, 'booking_id' => 1, 'estado' => 'En revisión', 'paso_actual' => 'En revisión',
            'id_usuario_agente_asignado' => 5, 'id_usuario_turista' => 1,
            'id_usuario_anfitrion' => 2, 'id_usuario_inicial' => 1,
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
}
