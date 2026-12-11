<?php

/** Verifica el acceso a reservas y los datos de contacto de la contraparte autorizada. */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaBookingController;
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
}
