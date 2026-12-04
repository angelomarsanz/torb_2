<?php

/** Pruebas aisladas del reinicio de alojamientos, sin utilizar la base ni archivos del servidor. */

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Reda\RedaAlojamiento\Services\ReinicioMediacionesService;
use Reda\RedaAlojamiento\Services\ReinicioReservacionesService;
use RuntimeException;
use Tests\TestCase;

class ReinicioReservacionesTest extends TestCase
{
    private string $rutaPublicaOriginal;

    /** Crea únicamente tablas mínimas en una base SQLite en memoria. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }
        $this->rutaPublicaOriginal = public_path();
        $this->app->usePublicPath(sys_get_temp_dir() . '/reda-reinicio-' . bin2hex(random_bytes(12)));
        Storage::fake('comprobantes_privados');

        $columnas = [
            'bookings' => ['attachment'],
            'mensajes_pagos' => ['comprobantes'],
            'eventos_mediacion' => ['disputa_id', 'actor_tipo', 'actor_id', 'accion', 'datos'],
            'messages' => ['booking_id', 'property_id'],
            'reda_mensajes_metadata' => ['message_id'],
            'booking_details' => ['booking_id'],
            'reserva_huespedes' => ['reserva_id'],
            'bank_dates' => ['booking_id'],
            'reviews' => ['booking_id'],
            'payout_penalties' => ['payout_id'],
            'withdrawals' => ['payout_id'],
            'penalty' => ['booking_id'],
            'payouts' => ['booking_id'],
            'wallets' => ['balance'],
            'property_dates' => ['status', 'price'],
            'reservaciones_experiencias' => ['experiencia_id'],
        ];
        foreach ($columnas as $nombre => $campos) {
            Schema::create($nombre, function (Blueprint $tabla) use ($campos) {
                $tabla->increments('id');
                foreach ($campos as $campo) {
                    $tabla->string($campo)->nullable();
                }
            });
        }
    }

    /** Restaura la ruta pública sin tocar archivos del servidor. */
    protected function tearDown(): void
    {
        $this->app->usePublicPath($this->rutaPublicaOriginal);
        parent::tearDown();
    }

    /** El reinicio elimina los datos acordados y conserva negocios y fechas disponibles. */
    public function test_reinicia_alojamientos_y_conserva_datos_ajenos(): void
    {
        DB::table('bookings')->insert([
            ['id' => 1, 'attachment' => '["123_comprobante de pago.jpg"]'],
            ['id' => 2, 'attachment' => null],
        ]);
        DB::table('mensajes_pagos')->insert(['comprobantes' => '["123_comprobante de pago.jpg"]']);
        DB::table('messages')->insert([
            ['id' => 1, 'booking_id' => 1, 'property_id' => 4],
            ['id' => 2, 'booking_id' => null, 'property_id' => null],
        ]);
        DB::table('reda_mensajes_metadata')->insert([['message_id' => 1], ['message_id' => 2]]);
        foreach (['booking_details', 'bank_dates', 'reviews', 'penalty', 'payouts'] as $tabla) {
            DB::table($tabla)->insert(['booking_id' => 1]);
        }
        DB::table('reserva_huespedes')->insert(['reserva_id' => 1]);
        DB::table('payout_penalties')->insert(['payout_id' => 1]);
        DB::table('withdrawals')->insert(['payout_id' => 1]);
        DB::table('wallets')->insert(['balance' => '10.50']);
        DB::table('property_dates')->insert([
            ['status' => 'Not available', 'price' => '0'],
            ['status' => 'Available', 'price' => '42'],
        ]);
        DB::table('reservaciones_experiencias')->insert(['experiencia_id' => 1]);

        $mediaciones = new MediacionesDePrueba();
        $resultado = DB::transaction(fn () => (new ReinicioReservacionesService())->reiniciar($mediaciones));

        $this->assertSame(2, $resultado['reservas']);
        $this->assertSame(['123_comprobante de pago.jpg'], $mediaciones->comprobantes);
        $this->assertSame(0, DB::table('bookings')->count());
        $this->assertSame(1, DB::table('messages')->count());
        $this->assertSame(1, DB::table('reda_mensajes_metadata')->count());
        $this->assertSame(0, DB::table('withdrawals')->count());
        $this->assertEquals(0, DB::table('wallets')->value('balance'));
        $this->assertSame('Available', DB::table('property_dates')->value('status'));
        $this->assertSame('42', DB::table('property_dates')->value('price'));
        $this->assertSame(1, DB::table('reservaciones_experiencias')->count());
    }

    /** Una ruta inválida aborta la transacción antes de borrar datos. */
    public function test_rechaza_comprobante_con_ruta_y_conserva_los_datos(): void
    {
        DB::table('bookings')->insert(['attachment' => '["../archivo.jpg"]']);
        try {
            DB::transaction(fn () => (new ReinicioReservacionesService())->reiniciar(new ReinicioMediacionesService()));
            $this->fail('Se esperaba el rechazo del nombre de comprobante.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('comprobante', $error->getMessage());
        }
        $this->assertSame(1, DB::table('bookings')->count());
    }

    /** Un esquema de pagos adicional no revisado impide un reinicio incompleto. */
    public function test_detiene_el_reinicio_si_existen_registros_de_pago_no_revisados(): void
    {
        DB::table('bookings')->insert(['attachment' => null]);
        Schema::create('payment_logs', function (Blueprint $tabla) {
            $tabla->increments('id');
        });
        try {
            DB::transaction(fn () => (new ReinicioReservacionesService())->reiniciar(new MediacionesDePrueba()));
            $this->fail('Se esperaba el rechazo del esquema de pagos no revisado.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('registros de pago', $error->getMessage());
        }
        $this->assertSame(1, DB::table('bookings')->count());
    }

    /** Detecta comprobantes que todavía están referenciados al reintentar la cola. */
    public function test_detecta_comprobantes_nuevamente_referenciados(): void
    {
        DB::table('bookings')->insert(['attachment' => '["123_actual.jpg"]']);
        DB::table('mensajes_pagos')->insert(['comprobantes' => '["456_otro.jpg"]']);
        $servicio = new ReinicioReservacionesService();
        $this->assertTrue($servicio->comprobanteEnUso('123_actual.jpg'));
        $this->assertTrue($servicio->comprobanteEnUso('456_otro.jpg'));
        $this->assertFalse($servicio->comprobanteEnUso('789_anterior.jpg'));
    }

    /** No elimina archivos aleatorios sin referencia de la carpeta compartida. */
    public function test_no_encola_archivos_sin_referencia_de_la_carpeta_compartida(): void
    {
        $nombre = str_repeat('a', 40) . '.png';
        Storage::disk('comprobantes_privados')->put($nombre, 'archivo de prueba');
        $mediaciones = new MediacionesDePrueba();
        DB::transaction(fn () => (new ReinicioReservacionesService())->reiniciar($mediaciones));
        $this->assertSame([], $mediaciones->comprobantes);
        Storage::disk('comprobantes_privados')->assertExists($nombre);
    }

    /** Conserva el soporte de discos personalizados sin confundirlos con las rutas antiguas. */
    public function test_encola_el_disco_personalizado_con_una_ruta_diferente(): void
    {
        Schema::create('adjuntos_mediacion_pendientes', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('ruta');
            $tabla->string('hash')->nullable();
            $tabla->timestamps();
        });
        $nombre = str_repeat('b', 40) . '.png';
        Storage::disk('comprobantes_privados')->put($nombre, 'archivo de prueba');
        (new ReinicioMediacionesService())->encolarComprobante($nombre);
        $this->assertSame(
            ['reserva:' . $nombre, 'reserva-disco:' . $nombre],
            DB::table('adjuntos_mediacion_pendientes')->orderBy('id')->pluck('ruta')->all()
        );
    }

    /** Una entrada antigua no elimina un archivo homónimo del disco actual. */
    public function test_conserva_las_entradas_privadas_anteriores_para_revision(): void
    {
        Schema::create('adjuntos_mediacion_pendientes', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('ruta');
            $tabla->string('hash')->nullable();
            $tabla->timestamps();
        });
        $nombre = str_repeat('c', 40) . '.png';
        Storage::disk('comprobantes_privados')->put($nombre, 'archivo de prueba');
        DB::table('adjuntos_mediacion_pendientes')->insert([
            'ruta' => 'reserva-privada:' . $nombre,
            'hash' => hash('sha256', 'archivo de prueba'),
        ]);
        $metodo = new \ReflectionMethod(ReinicioMediacionesService::class, 'procesarAdjuntos');
        $this->assertSame(1, $metodo->invoke(new ReinicioMediacionesService()));
        Storage::disk('comprobantes_privados')->assertExists($nombre);
    }
}

/** Captura los nombres encolados sin acceder al sistema de archivos. */
class MediacionesDePrueba extends ReinicioMediacionesService
{
    public array $comprobantes = [];

    /** Registra cada nombre de comprobante solicitado por el reinicio. */
    public function encolarComprobante(string $nombre): void
    {
        $this->comprobantes[] = $nombre;
    }
}
