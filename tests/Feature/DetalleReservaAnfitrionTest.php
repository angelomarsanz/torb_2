<?php

/** Verifica acceso a reservas, contacto de la contraparte y disponibilidad del calendario. */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaBookingController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaInboxController;
use Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService;
use RuntimeException;
use Tests\TestCase;

class DetalleReservaAnfitrionTest extends TestCase
{
    /** Crea datos mínimos en una base aislada para dos reservas de la misma propiedad. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }

        Schema::create('users', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('first_name');
            $tabla->string('last_name');
            $tabla->string('phone')->nullable();
            $tabla->string('formatted_phone')->nullable();
            $tabla->string('carrier_code')->nullable();
            $tabla->softDeletes();
        });
        Schema::create('properties', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('name');
            $tabla->string('slug');
            $tabla->unsignedInteger('host_id');
            $tabla->softDeletes();
        });
        Schema::create('bookings', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('property_id');
            $tabla->unsignedInteger('host_id');
            $tabla->unsignedInteger('user_id');
            $tabla->string('code');
            $tabla->string('status');
            $tabla->date('start_date');
            $tabla->date('end_date');
            $tabla->integer('guest');
            $tabla->integer('total_night');
            $tabla->decimal('total');
            $tabla->string('currency_code')->nullable();
            $tabla->string('transaction_id')->nullable();
            $tabla->integer('payment_method_id')->nullable();
            $tabla->softDeletes();
        });
        Schema::create('booking_details', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('booking_id');
            $tabla->string('field');
            $tabla->string('value')->nullable();
        });
        Schema::create('property_dates', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('property_id');
            $tabla->date('date')->nullable();
            $tabla->string('status');
        });
        Schema::create('property_photos', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('property_id');
            $tabla->boolean('cover_photo');
            $tabla->string('photo')->nullable();
        });
        Schema::create('property_address', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('property_id');
        });
        Schema::create('currency', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('code');
            $tabla->string('symbol');
        });
        DB::table('users')->insert([
            ['id' => 1, 'first_name' => 'Anfitrión', 'last_name' => 'Uno', 'phone' => '11111111', 'formatted_phone' => '+5811111111', 'carrier_code' => '58'],
            ['id' => 2, 'first_name' => 'Ana', 'last_name' => 'Prueba', 'phone' => '22222222', 'formatted_phone' => '+5822222222', 'carrier_code' => '58'],
            ['id' => 3, 'first_name' => 'Luis', 'last_name' => 'Prueba', 'phone' => null, 'formatted_phone' => '+58', 'carrier_code' => '58'],
            ['id' => 4, 'first_name' => 'Otra', 'last_name' => 'Persona', 'phone' => null, 'formatted_phone' => null, 'carrier_code' => null],
        ]);
        DB::table('properties')->insert([
            ['id' => 10, 'name' => 'Propiedad de prueba', 'slug' => 'propiedad-prueba', 'host_id' => 1],
            ['id' => 11, 'name' => 'Otra propiedad', 'slug' => 'otra-propiedad', 'host_id' => 4],
        ]);
        DB::table('bookings')->insert([
            ['id' => 21, 'property_id' => 10, 'host_id' => 1, 'user_id' => 2, 'code' => 'AAA',
                'status' => 'Pending', 'start_date' => '2030-01-01', 'end_date' => '2030-01-03',
                'guest' => 2, 'total_night' => 2, 'total' => 50, 'payment_method_id' => 4],
            ['id' => 22, 'property_id' => 10, 'host_id' => 1, 'user_id' => 3, 'code' => 'BBB',
                'status' => 'Pending', 'start_date' => '2030-02-01', 'end_date' => '2030-02-03',
                'guest' => 1, 'total_night' => 2, 'total' => 60, 'payment_method_id' => 4],
        ]);
    }

    /** El anfitrión recibe la reserva elegida, su estado y el teléfono del huésped. */
    public function test_el_anfitrion_consulta_la_reserva_seleccionada(): void
    {
        $this->actingAs(User::findOrFail(1));
        $solicitud = Request::create('/', 'GET', ['reserva_id' => 21]);
        $respuesta = (new RedaBookingController())->getBookingDetails($solicitud, 10)->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertSame('AAA', $respuesta['respuesta']['codigo']);
        $this->assertSame('Ana Prueba', $respuesta['respuesta']['nombre_huesped']);
        $this->assertSame(__('Pending'), $respuesta['respuesta']['estado']);
        $this->assertSame('huesped', $respuesta['respuesta']['tipo_contraparte']);
        $this->assertSame('+5822222222', $respuesta['respuesta']['telefono_contraparte']);
    }

    /** No se revela la reserva a otro usuario ni asociándola con otra propiedad. */
    public function test_rechaza_reservas_ajenas_o_con_propiedad_distinta(): void
    {
        $solicitud = Request::create('/', 'GET', ['reserva_id' => 21]);
        $this->actingAs(User::findOrFail(4));
        $this->assertSame(404, (new RedaBookingController())->getBookingDetails($solicitud, 10)->getStatusCode());
        $this->actingAs(User::findOrFail(1));
        $this->assertSame(404, (new RedaBookingController())->getBookingDetails($solicitud, 11)->getStatusCode());
    }

    /** El huésped recibe el estado y el teléfono de su anfitrión, no el suyo propio. */
    public function test_el_huesped_consulta_su_propia_reserva(): void
    {
        $this->actingAs(User::findOrFail(2));
        $respuesta = (new RedaBookingController())->getBookingDetails(Request::create('/'), 10)->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertSame('AAA', $respuesta['respuesta']['codigo']);
        $this->assertSame('Ana Prueba', $respuesta['respuesta']['nombre_huesped']);
        $this->assertSame(__('Pending'), $respuesta['respuesta']['estado']);
        $this->assertSame('anfitrion', $respuesta['respuesta']['tipo_contraparte']);
        $this->assertSame('+5811111111', $respuesta['respuesta']['telefono_contraparte']);
    }

    /** Un prefijo aislado no se presenta como número de teléfono. */
    public function test_el_prefijo_sin_numero_no_se_muestra_como_telefono(): void
    {
        $this->actingAs(User::findOrFail(1));
        $respuesta = (new RedaBookingController())->getBookingDetails(Request::create('/', 'GET', ['reserva_id' => 22]), 10)->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertNull($respuesta['respuesta']['telefono_contraparte']);
    }

    /** Prepara las tablas mínimas para abrir el Inbox sin consultar servicios externos. */
    private function prepararInbox(): void
    {
        Schema::create('messages', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('booking_id');
            $tabla->unsignedInteger('property_id');
            $tabla->unsignedInteger('sender_id');
            $tabla->unsignedInteger('receiver_id');
            $tabla->text('message');
            $tabla->boolean('read')->default(false);
            $tabla->softDeletes();
            $tabla->timestamps();
        });
        Schema::create('reda_mensajes_metadata', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('message_id');
            $tabla->string('sender_type');
        });
        Schema::create('destinatarios_informacion_mediacion', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('mensaje_id');
            $tabla->unsignedInteger('usuario_id');
        });
        Schema::create('disputas', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->unsignedInteger('booking_id');
        });
        Schema::create('admin', function (Blueprint $tabla) {
            $tabla->increments('id');
        });
        $servicio = \Mockery::mock(EstadoSolicitudInformacionService::class);
        $servicio->shouldReceive('adjuntar')->zeroOrMoreTimes();
        $this->app->instance(EstadoSolicitudInformacionService::class, $servicio);
    }

    /** Una reserva propia sin mensajes abre un chat vacío con el huésped correcto. */
    public function test_abre_chat_de_reserva_sin_mensajes(): void
    {
        $this->prepararInbox();
        $this->actingAs(User::findOrFail(1));
        $vista = (new RedaInboxController())->index(Request::create('/inbox', 'GET', ['id' => '21']));
        $datos = $vista->getData();
        $this->assertSame(21, $datos['booking']->id);
        $this->assertSame(2, $datos['booking']->user_id);
        $this->assertCount(0, $datos['sidebar_messages']);
        $this->assertCount(0, $datos['messages']);
    }

    /** El viajero abre la reserva propia y conversa con el anfitrión correspondiente. */
    public function test_el_viajero_abre_chat_con_su_anfitrion(): void
    {
        $this->prepararInbox();
        $this->actingAs(User::findOrFail(3));
        $datos = (new RedaInboxController())->index(Request::create('/inbox', 'GET', ['id' => '22']))->getData();
        $this->assertSame(22, $datos['booking']->id);
        $this->assertSame(3, $datos['booking']->user_id);
        $this->assertSame(1, $datos['booking']->host_id);
        $this->assertCount(0, $datos['messages']);
    }

    /** El hilo previo de la misma pareja se conserva aunque pertenezca a otra reserva. */
    public function test_abre_historial_agrupado_de_otra_reserva(): void
    {
        $this->prepararInbox();
        DB::table('bookings')->insert([
            'id' => 23, 'property_id' => 10, 'host_id' => 1, 'user_id' => 2, 'code' => 'CCC',
            'status' => 'Accepted', 'start_date' => '2030-03-01', 'end_date' => '2030-03-03',
            'guest' => 1, 'total_night' => 2, 'total' => 50,
        ]);
        DB::table('messages')->insert([
            'booking_id' => 23, 'property_id' => 10, 'sender_id' => 2, 'receiver_id' => 1,
            'message' => 'Mensaje anterior', 'read' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs(User::findOrFail(1));
        $datos = (new RedaInboxController())->index(Request::create('/inbox', 'GET', ['id' => '21']))->getData();
        $this->assertSame(21, $datos['booking']->id);
        $this->assertSame(23, $datos['sidebar_messages']->first()->booking_id);
        $this->assertCount(1, $datos['messages']);
        $this->assertSame('Mensaje anterior', $datos['messages']->first()->message);
    }

    /** Un usuario ajeno no puede abrir el chat de una reserva por su identificador. */
    public function test_no_abre_chat_de_reserva_ajena(): void
    {
        $this->prepararInbox();
        $this->actingAs(User::findOrFail(4));
        $this->expectException(ModelNotFoundException::class);
        (new RedaInboxController())->index(Request::create('/inbox', 'GET', ['id' => '21']));
    }

    /** Se conserva el número nacional cuando no existe un formato internacional útil. */
    public function test_usa_el_numero_nacional_si_no_hay_formato_completo(): void
    {
        DB::table('users')->where('id', 3)->update(['phone' => '33333333']);
        $this->actingAs(User::findOrFail(1));
        $respuesta = (new RedaBookingController())->getBookingDetails(Request::create('/', 'GET', ['reserva_id' => 22]), 10)->getData(true);
        $this->assertSame('33333333', $respuesta['respuesta']['telefono_contraparte']);
    }

    /** La lista de propiedades propias no incluye las de otro usuario. */
    public function test_identifica_las_propiedades_del_usuario(): void
    {
        $this->actingAs(User::findOrFail(1));
        $respuesta = (new RedaBookingController())->getActiveBookingPropertyIds()->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertSame([10 => 'propiedad-prueba'], $respuesta['respuesta']['propiedades_propias']);
    }

    /** Combina bloqueos manuales y reservas, sin bloquear la salida ni fechas de otras propiedades. */
    public function test_disponibilidad_incluye_noches_bloqueadas_por_el_anfitrion(): void
    {
        $hoy = new \DateTimeImmutable('today');
        $fechaManual = $hoy->modify('+3 days')->format('Y-m-d');
        $fechaLibre = $hoy->modify('+4 days')->format('Y-m-d');
        $fechaOtraPropiedad = $hoy->modify('+5 days')->format('Y-m-d');
        $fechaPasada = $hoy->modify('-1 day')->format('Y-m-d');
        $llegada = $hoy->modify('+10 days')->format('Y-m-d');
        $nocheFinal = $hoy->modify('+11 days')->format('Y-m-d');
        $salida = $hoy->modify('+12 days')->format('Y-m-d');

        DB::table('bookings')->where('id', 21)->update(['start_date' => $llegada, 'end_date' => $salida]);
        DB::table('bookings')->where('id', 22)->update(['status' => 'Cancelled']);
        DB::table('property_dates')->insert([
            ['property_id' => 10, 'date' => $fechaManual, 'status' => 'Not available'],
            ['property_id' => 10, 'date' => $fechaLibre, 'status' => 'Available'],
            ['property_id' => 11, 'date' => $fechaOtraPropiedad, 'status' => 'Not available'],
            ['property_id' => 10, 'date' => $fechaPasada, 'status' => 'Not available'],
        ]);
        $respuesta = (new RedaBookingController())->obtenerFechasOcupadas(10)->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertEqualsCanonicalizing([
            ['from' => $llegada, 'to' => $nocheFinal],
            ['from' => $fechaManual, 'to' => $fechaManual],
        ], $respuesta['respuesta']);
    }

    /** El calendario rápido solo entrega reservas y bloqueos al propietario. */
    public function test_calendario_rapido_requiere_propietario_y_conserva_los_bloqueos(): void
    {
        $hoy = new \DateTimeImmutable('today');
        $inicio = $hoy->modify('+10 days')->format('Y-m-d');
        $ultimaNoche = $hoy->modify('+11 days')->format('Y-m-d');
        $salida = $hoy->modify('+12 days')->format('Y-m-d');
        $bloqueo = $hoy->modify('+15 days')->format('Y-m-d');
        DB::table('bookings')->where('id', 21)->update(['start_date' => $inicio, 'end_date' => $salida]);
        DB::table('bookings')->where('id', 22)->update(['status' => 'Cancelled']);
        DB::table('property_dates')->insert(['property_id' => 10, 'date' => $bloqueo, 'status' => 'Not available']);

        $this->actingAs(User::findOrFail(1));
        $respuesta = (new RedaBookingController())->obtenerDisponibilidadPropia(10)->getData(true);
        $this->assertTrue($respuesta['success']);
        $this->assertEqualsCanonicalizing([
            ['from' => $inicio, 'to' => $ultimaNoche],
            ['from' => $bloqueo, 'to' => $bloqueo],
        ], $respuesta['respuesta']);
        $this->assertSame(404, (new RedaBookingController())->obtenerDisponibilidadPropia(11)->getStatusCode());
        $this->assertSame(404, (new RedaBookingController())->obtenerDisponibilidadPropia(999)->getStatusCode());
    }

    /** Una fecha bloqueada manualmente sigue ocupada aunque sea la salida de una reserva. */
    public function test_salida_de_reserva_se_bloquea_si_el_anfitrion_bloqueo_esa_noche(): void
    {
        $llegada = (new \DateTimeImmutable('today'))->modify('+10 days')->format('Y-m-d');
        $salida = (new \DateTimeImmutable('today'))->modify('+12 days')->format('Y-m-d');
        DB::table('bookings')->where('id', 21)->update(['start_date' => $llegada, 'end_date' => $salida]);
        DB::table('bookings')->where('id', 22)->update(['status' => 'Cancelled']);
        DB::table('property_dates')->insert(['property_id' => 10, 'date' => $salida, 'status' => 'Not available']);
        $respuesta = (new RedaBookingController())->obtenerFechasOcupadas(10)->getData(true);
        $this->assertContains(['from' => $salida, 'to' => $salida], $respuesta['respuesta']);
    }
}
