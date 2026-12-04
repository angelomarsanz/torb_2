<?php

/** Verifica la carga de comprobantes, la ruta administrativa y la ausencia de la ruta de chat. */

namespace Tests\Feature;

use App\Http\Middleware\CheckPermission;
use App\Models\Admin;
use App\Models\Bookings;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Reda\RedaAlojamiento\RedaAlojamientoServiceProvider;
use Reda\RedaAlojamiento\Services\ProcesadorTransferenciaPrivada;
use RuntimeException;
use Tests\TestCase;

class ComprobantesPrivadosTest extends TestCase
{
    private $raizWebOriginal;
    private $raizConfigurada;

    /** Aísla las tablas y archivos utilizados por las pruebas. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }
        $this->raizConfigurada = config('filesystems.disks.comprobantes_privados.root');
        Storage::fake('comprobantes_privados');
        $this->raizWebOriginal = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $_SERVER['DOCUMENT_ROOT'] = public_path();
        Schema::create('gateways', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('alias');
        });
        Schema::create('bookings', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->text('attachment')->nullable();
            $tabla->softDeletes();
        });
        DB::table('gateways')->insert(['alias' => 'directbanktransfer']);
    }

    /** Restablece la raíz web simulada. */
    protected function tearDown(): void
    {
        if ($this->raizWebOriginal === null) {
            unset($_SERVER['DOCUMENT_ROOT']);
        } else {
            $_SERVER['DOCUMENT_ROOT'] = $this->raizWebOriginal;
        }
        parent::tearDown();
    }

    /** La configuración anterior en caché se actualiza sin modificar un disco personalizado. */
    public function test_actualiza_la_ruta_anterior_y_respeta_una_configuracion_personalizada(): void
    {
        $proveedor = new RedaAlojamientoServiceProvider($this->app);
        config(['filesystems.disks.comprobantes_privados' => [
            'driver' => 'local',
            'root' => dirname(base_path()) . '/reda-comprobantes-privados',
        ]]);
        $proveedor->register();
        $this->assertSame(public_path('uploads/booking'), config('filesystems.disks.comprobantes_privados.root'));

        config(['filesystems.disks.comprobantes_privados' => ['driver' => 'local', 'root' => '/ruta-personalizada']]);
        $proveedor->register();
        $this->assertSame('/ruta-personalizada', config('filesystems.disks.comprobantes_privados.root'));
    }

    /** La carga funciona incluso si el disco está bajo la raíz web. */
    public function test_el_procesador_guarda_comprobantes_en_el_disco_configurado(): void
    {
        $this->assertSame(public_path('uploads/booking'), $this->raizConfigurada);
        $_SERVER['DOCUMENT_ROOT'] = base_path();
        $archivo = UploadedFile::fake()->createWithContent('prueba.png', 'contenido de prueba');
        $solicitud = Request::create('/', 'POST', ['note' => 'Nota'], [], ['attachment' => [$archivo]]);
        $respuesta = (new ProcesadorTransferenciaPrivada())->pay($solicitud);
        $nombres = json_decode($respuesta->attachments, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $nombres);
        Storage::disk('comprobantes_privados')->assertExists($nombres[0]);
    }

    /** Un error de escritura se registra y se propaga. */
    public function test_registra_y_propaga_errores_de_escritura(): void
    {
        $archivo = Mockery::mock(UploadedFile::class);
        $archivo->shouldReceive('store')->once()->andThrow(new RuntimeException('Error de prueba'));
        $solicitud = Mockery::mock(Request::class);
        $solicitud->shouldReceive('file')->once()->with('attachment')->andReturn([$archivo]);
        Log::shouldReceive('error')->once()->withArgs(fn ($mensaje, $contexto) =>
            str_contains($mensaje, 'Error al procesar el comprobante')
            && $contexto['tipo'] === RuntimeException::class
        );
        $this->expectException(RuntimeException::class);
        (new ProcesadorTransferenciaPrivada())->pay($solicitud);
    }

    /** La ruta administrativa exige el permiso y el chat no recibe una ruta de comprobante. */
    public function test_la_ruta_administrativa_exige_permiso(): void
    {
        $nombre = str_repeat('a', 40) . '.png';
        Storage::disk('comprobantes_privados')->put($nombre, 'comprobante');
        DB::table('bookings')->insert(['id' => 1, 'attachment' => json_encode([$nombre])]);
        $reserva = Bookings::findOrFail(1);
        $this->assertNull($reserva->attachment);
        $ruta = route('reda.admin.comprobante', ['reserva' => 1, 'indice' => 0]);
        $this->get($ruta)->assertRedirect();
        $usuario = new User();
        $usuario->id = 2;
        $this->actingAs($usuario)->get($ruta)->assertRedirect();
        $this->assertNull($reserva->attachment);
        $this->assertNull($this->app['router']->getRoutes()->getByName('reda.pago.comprobante'));
        $middleware = $this->app['router']->getRoutes()->getByName('reda.admin.comprobante')->gatherMiddleware();
        $this->assertContains('guest:admin', $middleware);
        $this->assertContains('permission:manage_bookings', $middleware);
        $admin = new Admin();
        $admin->id = 1;
        $this->actingAs($admin, 'admin')->withoutMiddleware(CheckPermission::class);
        $this->assertSame([$ruta], $reserva->attachment);
        $this->get($ruta)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }
}
