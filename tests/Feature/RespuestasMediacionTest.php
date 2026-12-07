<?php

/** Comprueba aislamiento, sustitución y filtrado de plantillas de mediación. */

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\BookingDetails;
use App\Models\Bookings;
use App\Models\Properties;
use App\Models\User;
use Modules\Gateway\Entities\Gateway;
use Reda\RedaAlojamiento\Models\PlantillaTexto;
use Reda\RedaAlojamiento\Services\PlantillasTextoService;
use RuntimeException;
use Tests\TestCase;

class RespuestasMediacionTest extends TestCase
{
    /** Utiliza exclusivamente una base SQLite aislada en memoria. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }
        Schema::dropIfExists('plantillas_textos');
        Schema::dropIfExists('reserva_huespedes');
        Schema::dropIfExists('country');
        Schema::create('plantillas_textos', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('contexto')->nullable();
            $tabla->string('nombre')->nullable();
            $tabla->text('contenido')->nullable();
            $tabla->integer('orden')->nullable();
        });
        Schema::create('reserva_huespedes', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->integer('reserva_id')->nullable();
            $tabla->integer('adultos')->nullable();
            $tabla->integer('ninos')->nullable();
        });
        Schema::create('country', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('short_name');
            $tabla->string('name');
        });
    }

    /** Excluye otros contextos y resuelve empates por ID, conservando saltos de línea. */
    public function test_lista_solo_respuestas_de_mediacion_en_orden_y_texto_plano(): void
    {
        DB::table('plantillas_textos')->insert([
            ['id' => 3, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Tercera', 'contenido' => '<p>Fin</p>', 'orden' => 2],
            ['id' => 2, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Segunda', 'contenido' => '<p>Hola<br>Gracias</p>', 'orden' => 1],
            ['id' => 1, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Primera', 'contenido' => '<b>Buenos días</b>', 'orden' => 1],
            ['id' => 4, 'contexto' => PlantillaTexto::CONTEXTO_RESERVA, 'nombre' => 'Reserva', 'contenido' => 'No mostrar', 'orden' => 0],
        ]);
        $resultado = (new PlantillasTextoService())->opcionesMediacion(null);
        $this->assertSame([1, 2, 3], array_column($resultado, 'id'));
        $this->assertSame("Hola\nGracias", $resultado[1]['texto']);
    }

    /** La lista vacía permite seguir usando el chat sin plantillas. */
    public function test_devuelve_lista_vacia_sin_respuestas(): void
    {
        $this->assertSame([], (new PlantillasTextoService())->opcionesMediacion(null));
    }

    /** Aísla las plantillas de solicitud y conserva su orden y sus saltos de línea. */
    public function test_lista_solo_plantillas_de_solicitud_en_orden_y_texto_plano(): void
    {
        DB::table('plantillas_textos')->insert([
            ['id' => 3, 'contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Tercera', 'contenido' => '<p>Final</p>', 'orden' => 2],
            ['id' => 2, 'contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Segunda', 'contenido' => '<p>Documento<br>Gracias</p>', 'orden' => 1],
            ['id' => 1, 'contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Primera', 'contenido' => '<b>Detalle</b>', 'orden' => 1],
            ['id' => 4, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Chat', 'contenido' => 'No mostrar', 'orden' => 0],
        ]);
        $servicio = new PlantillasTextoService();
        $resultado = $servicio->opcionesSolicitudInformacion(null);
        $this->assertSame([1, 2, 3], array_column($resultado, 'id'));
        $this->assertSame("Documento\nGracias", $resultado[1]['texto']);
        $this->assertSame([4], array_column($servicio->opcionesMediacion(null), 'id'));
    }

    /** Sin plantillas el selector puede permanecer vacío. */
    public function test_devuelve_lista_vacia_sin_plantillas_de_solicitud(): void
    {
        $this->assertSame([], (new PlantillasTextoService())->opcionesSolicitudInformacion(null));
    }

    /** Las variables se resuelven desde la reserva real para ambos tipos de plantilla. */
    public function test_sustituye_todos_los_datos_persistidos_en_ambos_contextos(): void
    {
        DB::table('country')->insert(['short_name' => 'VE', 'name' => 'Venezuela']);
        DB::table('reserva_huespedes')->insert(['reserva_id' => 42, 'adultos' => 2, 'ninos' => 0]);
        $texto = '{anfitrion} / {huesped} / {alojamiento} / {llegada} / {salida} / {adultos} / {ninos} / {total_personas} / {pais} / {metodo_pago}';
        DB::table('plantillas_textos')->insert([
            ['contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Chat', 'contenido' => $texto, 'orden' => 1],
            ['contexto' => PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, 'nombre' => 'Solicitud', 'contenido' => $texto, 'orden' => 1],
        ]);
        $reserva = new Bookings();
        $reserva->forceFill(['id' => 42, 'guest' => 2, 'start_date' => '2026-12-17', 'end_date' => '2026-12-19']);
        $reserva->setRelation('host', (new User())->forceFill(['first_name' => 'Ana', 'last_name' => 'Pérez']));
        $reserva->setRelation('users', (new User())->forceFill(['first_name' => 'Luis', 'last_name' => 'Díaz']));
        $reserva->setRelation('properties', (new Properties())->forceFill(['name' => 'Casa']));
        $reserva->setRelation('payment_methods', new Gateway(['alias' => 'directbanktransfer', 'name' => 'Banco']));
        $reserva->setRelation('booking_details', collect([
            (new BookingDetails())->forceFill(['field' => 'country', 'value' => 'VE']),
            (new BookingDetails())->forceFill(['field' => 'reda_metodo_pago_demo', 'value' => 'pago_movil']),
        ]));
        $esperado = 'Ana Pérez / Luis Díaz / Casa / 17/12/2026 / 19/12/2026 / 2 / 0 / 2 / Venezuela / Pago móvil Venezuela';
        $servicio = new PlantillasTextoService();
        $this->assertSame($esperado, $servicio->opcionesMediacion($reserva)[0]['texto']);
        $this->assertSame($esperado, $servicio->opcionesSolicitudInformacion($reserva)[0]['texto']);
    }

    /** Oculta solo las opciones con datos faltantes, sin confundir cero con ausencia. */
    public function test_oculta_plantillas_con_datos_faltantes_y_conserva_las_compatibles(): void
    {
        DB::table('reserva_huespedes')->insert(['reserva_id' => 42, 'adultos' => null, 'ninos' => 0]);
        DB::table('plantillas_textos')->insert([
            ['id' => 1, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Sin dato', 'contenido' => 'Adultos: {adultos}', 'orden' => 1],
            ['id' => 2, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Cero', 'contenido' => 'Niños: {ninos}', 'orden' => 2],
            ['id' => 3, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Total', 'contenido' => 'Total: {total_personas}', 'orden' => 3],
            ['id' => 4, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Sin variables', 'contenido' => 'Gracias', 'orden' => 4],
            ['id' => 5, 'contexto' => PlantillaTexto::CONTEXTO_MEDIACION, 'nombre' => 'Sin país', 'contenido' => 'País: {pais}', 'orden' => 5],
        ]);
        $reserva = new Bookings();
        $reserva->forceFill(['id' => 42, 'guest' => 2]);
        $reserva->setRelation('booking_details', collect());
        $servicio = new PlantillasTextoService();
        $resultado = $servicio->opcionesMediacion($reserva);
        $this->assertSame([2, 3, 4], array_column($resultado, 'id'));
        $this->assertSame('Niños: 0', $resultado[0]['texto']);
        $this->assertSame('Total: 2', $resultado[1]['texto']);
        $this->assertSame([4], array_column($servicio->opcionesMediacion(null), 'id'));
        DB::table('reserva_huespedes')->delete();
        $reserva->setRelation('booking_details', collect([
            (new BookingDetails())->forceFill(['field' => 'adultos', 'value' => '1']),
            (new BookingDetails())->forceFill(['field' => 'ninos', 'value' => '1']),
        ]));
        $resultado = $servicio->opcionesMediacion($reserva);
        $this->assertSame([1, 2, 3, 4], array_column($resultado, 'id'));
        $this->assertSame('Total: 2', $resultado[2]['texto']);
    }
}
