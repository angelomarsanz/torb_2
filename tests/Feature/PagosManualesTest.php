<?php

/**
 * Verifica la infraestructura común de pagos de confirmación manual (Modules/Gateway) y el addon Pago Móvil:
 * reconocimiento centralizado (module.json "offline"), conversión con las tasas de Ajustes > Divisas, comprobantes,
 * trazabilidad, bloqueo de comprobantes duplicados, bank_dates sin duplicados y configuración administrativa.
 */

namespace Tests\Feature;

use App\Http\Controllers\PaymentController;
use App\Models\Bookings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\Gateway\Entities\GatewayModule;
use Modules\Gateway\Entities\ManualPayment;
use Modules\Gateway\Services\ManualPayments\AmountConverter;
use Modules\Gateway\Services\ManualPayments\BookingPaymentContext;
use Modules\Gateway\Services\ManualPayments\PaymentRecorder;
use Modules\Gateway\Services\ManualPayments\PendingPaymentGuard;
use Modules\Gateway\Services\ManualPayments\ReceiptStorage;
use Modules\BinanceUsdt\Http\Controllers\BinanceUsdtController;
use Modules\BinanceUsdt\Processor\BinanceUsdtProcessor;
use Modules\PagoMovil\Http\Controllers\PagoMovilController;
use Modules\PagoMovil\Processor\PagoMovilProcessor;
use Reda\RedaAlojamiento\Http\Controllers\General\PasarelaPagoController;
use RuntimeException;
use Tests\TestCase;

class PagosManualesTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private int $idVes;
    private int $idGatewayManual;
    private int $idGatewayAutomatico;
    private array $archivosTemporales = [];

    /** Crea las tablas mínimas y los datos base; el sistema real corre en Vesta con la base de datos completa. */
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Estas pruebas requieren SQLite en memoria.');
        }

        Cache::flush();
        PaymentRecorder::flushTableCache();

        Schema::create('currency', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('name');
            $tabla->string('code');
            $tabla->string('symbol');
            $tabla->decimal('rate', 10, 2);
            $tabla->string('status')->default('Active');
            $tabla->string('default')->default('0');
        });
        Schema::create('settings', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('name');
            $tabla->text('value')->nullable();
            $tabla->string('type')->nullable();
        });
        Schema::create('gateways', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('alias');
            $tabla->string('name')->nullable();
            $tabla->tinyInteger('sandbox')->default(1);
            $tabla->text('data')->nullable();
            $tabla->text('instruction')->nullable();
            $tabla->string('image')->nullable();
            $tabla->tinyInteger('status')->default(0);
            $tabla->timestamps();
        });
        Schema::create('bookings', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('status')->nullable();
            $tabla->integer('payment_method_id')->default(0);
            $tabla->text('attachment')->nullable();
            $tabla->softDeletes();
        });
        Schema::create('bank_dates', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->integer('booking_id');
            $tabla->date('date');
        });
        (require base_path('Modules/Gateway/Database/Migrations/2026_12_08_100000_create_manual_payments_table.php'))->up();

        DB::table('currency')->insert([
            ['name' => 'US Dollar', 'code' => 'USD', 'symbol' => '$', 'rate' => 1, 'status' => 'Active', 'default' => '1'],
            ['name' => 'Euro', 'code' => 'EUR', 'symbol' => '€', 'rate' => 0.88, 'status' => 'Active', 'default' => '0'],
            ['name' => 'Bolívar Venezolano', 'code' => 'VES', 'symbol' => 'Bs', 'rate' => 900, 'status' => 'Active', 'default' => '0'],
            ['name' => 'Yuan', 'code' => 'CNY', 'symbol' => '¥', 'rate' => 6.37, 'status' => 'Inactive', 'default' => '0'],
        ]);
        $this->idVes = (int) DB::table('currency')->where('code', 'VES')->value('id');
        DB::table('settings')->insert(['name' => 'money_format', 'value' => 'after', 'type' => 'preferences']);

        $this->idGatewayManual = (int) DB::table('gateways')->insertGetId(['alias' => 'directbanktransfer', 'name' => 'Transferencia Bancaria', 'data' => '{}', 'status' => 1]);
        $this->idGatewayAutomatico = (int) DB::table('gateways')->insertGetId(['alias' => 'paypal', 'name' => 'Paypal', 'data' => '{}', 'status' => 1]);

        config(['pagomovil' => include base_path('Modules/PagoMovil/Config/config.php')]);
        config(['binanceusdt' => include base_path('Modules/BinanceUsdt/Config/config.php')]);
        session(['currency' => 'USD']);
    }

    /** Elimina archivos temporales y las imágenes de prueba de Pago Móvil. */
    protected function tearDown(): void
    {
        foreach ($this->archivosTemporales as $ruta) {
            File::delete($ruta);
        }
        File::deleteDirectory(public_path('uploads/pagomovil_prueba'));
        parent::tearDown();
    }

    /** Crea un archivo real (el tipo MIME se detecta por contenido) listo para subir. */
    private function archivo(string $contenido, string $nombre): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'pm');
        file_put_contents($ruta, $contenido);
        $this->archivosTemporales[] = $ruta;

        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    private function png(string $nombre = 'comprobante.png'): UploadedFile
    {
        return $this->archivo(base64_decode(self::PNG), $nombre);
    }

    private function pdf(string $nombre = 'comprobante.pdf'): UploadedFile
    {
        return $this->archivo("%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF", $nombre);
    }

    private function configurarPagoMovil(array $extra = [], int $estado = 1): void
    {
        $datos = array_merge([
            'name' => 'Pago Móvil Mercantil',
            'phone' => '0414-1234567',
            'document' => 'V-012345678',
            'bank_code' => '0105',
            'holder' => '',
            'currency_id' => $this->idVes,
            'status' => (string) $estado,
            'qr_image' => null,
            'logo_image' => null,
        ], $extra);
        DB::table('gateways')->where('alias', 'pagomovil')->delete();
        DB::table('gateways')->insert([
            'alias' => 'pagomovil', 'name' => $datos['name'], 'data' => json_encode($datos), 'status' => $estado,
        ]);
    }

    private function listaDePrecios(float $total, string $divisa): void
    {
        Session::put('payment_price_list', (object) ['total' => $total, 'currency' => $divisa]);
        Session::put('currency', $divisa);
    }

    // ---------------------------------------------------------------- reconocimiento centralizado

    /** Solo los gateways con "offline": true son de confirmación manual. */
    public function test_reconoce_los_medios_manuales_desde_module_json(): void
    {
        $this->assertTrue(isOfflineGateway('directbanktransfer'));
        $this->assertTrue(isOfflineGateway('pagomovil'));
        $this->assertTrue(isOfflineGateway('binanceusdt'));
        foreach (['paypal', 'stripe', 'razorpay', 'paystack', 'paytr', 'yookassa', 'flutterwave', 'inexistente', '', null] as $alias) {
            $this->assertFalse(isOfflineGateway($alias), 'No debe ser manual: ' . var_export($alias, true));
        }
    }

    /** Gateway no puede depender del plugin REDA (evita dependencias circulares). */
    public function test_gateway_no_referencia_al_plugin(): void
    {
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('Modules/Gateway')));
        foreach ($iterador as $archivo) {
            if ($archivo->isFile() && $archivo->getExtension() === 'php') {
                $this->assertStringNotContainsString('Reda\\RedaAlojamiento', file_get_contents($archivo->getPathname()), $archivo->getPathname());
            }
        }
    }

    /** Un módulo sin fila en gateways ya no rompe el listado de pasarelas. */
    public function test_el_listado_de_pasarelas_tolera_modulos_sin_fila(): void
    {
        $nombres = (new GatewayModule)->setNameOnly()->paymentGateways();
        $this->assertContains('Transferencia Bancaria', $nombres);
        $this->assertNotContains(null, $nombres);
    }

    // ---------------------------------------------------------------- divisas

    /** El monto usa la tasa configurada en Ajustes > Divisas y valida que la divisa esté activa. */
    public function test_convierte_con_las_tasas_de_ajustes_y_valida_la_divisa(): void
    {
        $conversor = new AmountConverter;
        $this->assertEquals(90000.0, $conversor->convert(100.0, 'USD', 'VES'));
        $this->assertNotNull($conversor->activeCurrency($this->idVes));
        $this->assertNull($conversor->activeCurrency(999));
        $this->assertNull($conversor->activeCurrency(DB::table('currency')->where('code', 'CNY')->value('id')));
        $this->assertNull($conversor->activeCurrency(null));
        $this->assertSame('35.000,00 Bs', $conversor->format(35000.0, $conversor->activeCurrency($this->idVes)));
    }

    /** El monto del contexto sigue la ruta del sistema: divisa del footer → divisa por defecto → divisa del medio. */
    public function test_el_contexto_de_reserva_calcula_el_monto_sin_discrepancias(): void
    {
        $this->listaDePrecios(100.0, 'USD');
        $this->assertEquals(90000.0, BookingPaymentContext::fromSession()->amountIn('VES'));

        $this->listaDePrecios(88.0, 'EUR');
        $this->assertEquals(90000.0, BookingPaymentContext::fromSession()->amountIn('VES'));

        // Si el footer ya está en la divisa del medio, el monto coincide con el total sin conversiones.
        $this->listaDePrecios(35123.45, 'VES');
        $this->assertEquals(35123.45, BookingPaymentContext::fromSession()->amountIn('VES'));
    }

    // ---------------------------------------------------------------- comprobantes

    /** Solo JPG, PNG, WEBP y PDF reales; el tipo se comprueba por contenido, no por el nombre. */
    public function test_valida_el_tipo_real_de_los_comprobantes(): void
    {
        $valido = Validator::make(['attachment' => [$this->png('a.jpg'), $this->pdf()]], ReceiptStorage::rules());
        $this->assertTrue($valido->passes(), json_encode($valido->errors()->all()));

        $php = $this->archivo('<?php echo 1;', 'fotografia.png');
        $this->assertTrue(Validator::make(['attachment' => [$php]], ReceiptStorage::rules())->fails());

        $texto = $this->archivo('texto plano', 'nota.pdf');
        $this->assertTrue(Validator::make(['attachment' => [$texto]], ReceiptStorage::rules())->fails());

        $demasiados = array_map(fn () => $this->png(), range(1, ReceiptStorage::MAX_FILES + 1));
        $this->assertTrue(Validator::make(['attachment' => $demasiados], ReceiptStorage::rules())->fails());
        $this->assertTrue(Validator::make([], ReceiptStorage::rules())->fails());
    }

    /** Los archivos se guardan con nombre aleatorio y se limpian si alguno falla. */
    public function test_guarda_con_nombre_aleatorio_y_no_deja_cargas_parciales(): void
    {
        Storage::fake('comprobantes_privados');
        $guardados = (new ReceiptStorage)->store([$this->png('mi-recibo.png'), $this->pdf('mi-recibo.pdf')]);

        $this->assertCount(2, $guardados);
        $this->assertSame('image/png', $guardados[0]['mime']);
        $this->assertSame('application/pdf', $guardados[1]['mime']);
        foreach ($guardados as $guardado) {
            $this->assertStringNotContainsString('mi-recibo', $guardado['name']);
            Storage::disk('comprobantes_privados')->assertExists($guardado['name']);
        }

        Storage::fake('comprobantes_privados');
        try {
            (new ReceiptStorage)->store([$this->png(), $this->archivo('<?php echo 1;', 'x.png')]);
            $this->fail('Se esperaba el rechazo del archivo no permitido.');
        } catch (RuntimeException $error) {
            $this->assertSame([], Storage::disk('comprobantes_privados')->allFiles());
        }
    }

    // ---------------------------------------------------------------- procesador de Pago Móvil

    /** El monto, la divisa y el destinatario salen del servidor; el cliente no puede alterarlos. */
    public function test_pago_movil_calcula_en_el_servidor_y_queda_pendiente(): void
    {
        Storage::fake('comprobantes_privados');
        $this->configurarPagoMovil();
        $this->listaDePrecios(100.0, 'USD');

        $solicitud = Request::create('/', 'POST', [
            'note' => 'Pago realizado', 'amount' => '1', 'expected_amount' => '1', 'phone' => '0000', 'bank_code' => '9999',
        ], [], ['attachment' => [$this->png(), $this->pdf()]]);

        $respuesta = (new PagoMovilProcessor)->pay($solicitud);
        $datos = $respuesta->payload();

        $this->assertSame('pending', $respuesta->getStatus());
        $this->assertSame('pagomovil', $respuesta->payment_method->alias);
        $this->assertEquals(90000.0, $datos['expected_amount']);
        $this->assertSame('VES', $datos['currency_code']);
        $this->assertEquals(900.0, $datos['rate_used']);
        $this->assertCount(2, json_decode($respuesta->attachments, true));

        $destinatario = array_column($datos['recipient_snapshot'], 'value', 'label');
        $this->assertSame('0105 - Banco Mercantil', $destinatario['Bank']);
        $this->assertSame('0414-1234567', $destinatario['Phone number']);
        $this->assertSame('V-012345678', $destinatario['Identity document']);
        $this->assertArrayNotHasKey('Account holder', $destinatario, 'El titular vacío no debe registrarse.');
    }

    /** El titular solo se registra si está configurado. */
    public function test_pago_movil_incluye_el_titular_cuando_existe(): void
    {
        Storage::fake('comprobantes_privados');
        $this->configurarPagoMovil(['holder' => 'María Pérez']);
        $this->listaDePrecios(10.0, 'USD');

        $respuesta = (new PagoMovilProcessor)->pay(Request::create('/', 'POST', ['note' => 'x'], [], ['attachment' => [$this->png()]]));

        $destinatario = array_column($respuesta->payload()['recipient_snapshot'], 'value', 'label');
        $this->assertSame('María Pérez', $destinatario['Account holder']);
    }

    /** Un medio inactivo o con divisa no disponible se rechaza antes de guardar comprobantes. */
    public function test_pago_movil_rechaza_medio_inactivo_o_divisa_no_disponible(): void
    {
        Storage::fake('comprobantes_privados');
        $this->listaDePrecios(10.0, 'USD');
        $solicitud = fn () => Request::create('/', 'POST', ['note' => 'x'], [], ['attachment' => [$this->png()]]);

        $this->configurarPagoMovil([], 0);
        try {
            (new PagoMovilProcessor)->pay($solicitud());
            $this->fail('Un medio inactivo no debe procesar pagos.');
        } catch (RuntimeException $error) {
            $this->assertSame([], Storage::disk('comprobantes_privados')->allFiles());
        }

        $this->configurarPagoMovil(['currency_id' => 999]);
        try {
            (new PagoMovilProcessor)->pay($solicitud());
            $this->fail('Una divisa inexistente no debe procesar pagos.');
        } catch (RuntimeException $error) {
            $this->assertSame([], Storage::disk('comprobantes_privados')->allFiles());
        }

        $this->configurarPagoMovil(['currency_id' => DB::table('currency')->where('code', 'CNY')->value('id')]);
        $this->expectException(RuntimeException::class);
        (new PagoMovilProcessor)->pay($solicitud());
    }

    // ---------------------------------------------------------------- trazabilidad y duplicados

    private function reserva(string $estado, int $metodo, ?string $adjunto = null): Bookings
    {
        $id = DB::table('bookings')->insertGetId(['status' => $estado, 'payment_method_id' => $metodo, 'attachment' => $adjunto]);

        return Bookings::findOrFail($id);
    }

    /** Un pago manual pendiente bloquea otro envío; aprobado, rechazado o automático no lo bloquea. */
    public function test_bloquea_comprobantes_duplicados_solo_con_pago_manual_pendiente(): void
    {
        $guardia = new PendingPaymentGuard;
        $recorder = new PaymentRecorder;

        $reserva = $this->reserva('Processing', $this->idGatewayManual);
        $this->assertFalse($guardia->hasPending($reserva), 'Sin comprobante registrado no hay pago pendiente.');

        $recorder->record($reserva, ['gateway_alias' => 'directbanktransfer', 'receipts' => [['name' => 'a.png']]]);
        $this->assertTrue($guardia->hasPending($reserva));

        $recorder->markStatus($reserva, ManualPayment::STATUS_APPROVED);
        $this->assertFalse($guardia->hasPending($reserva));
        $this->assertSame(ManualPayment::STATUS_APPROVED, ManualPayment::first()->status);

        $this->assertFalse($guardia->hasPending($this->reserva('Processing', $this->idGatewayAutomatico, '["a.png"]')));
        $this->assertFalse($guardia->hasPending($this->reserva('Processing', 0)));
        $this->assertFalse($guardia->hasPending($this->reserva('Accepted', $this->idGatewayManual, '["a.png"]')));
        $this->assertFalse($guardia->hasPending($this->reserva('Declined', $this->idGatewayManual, '["a.png"]')));
    }

    /** Las reservas anteriores a manual_payments se reconocen por su comprobante adjunto. */
    public function test_reconoce_pagos_manuales_anteriores_a_la_tabla_de_trazabilidad(): void
    {
        $this->assertTrue((new PendingPaymentGuard)->hasPending($this->reserva('Pending', $this->idGatewayManual, '["a.png"]')));
        $this->assertTrue((new PendingPaymentGuard)->hasPending($this->reserva('Processing', $this->idGatewayManual, '["a.png"]')));
    }

    /** Rechazar un pago lo marca como rechazado y solo afecta a la reserva indicada. */
    public function test_el_rechazo_actualiza_solo_los_pagos_de_su_reserva(): void
    {
        $recorder = new PaymentRecorder;
        $uno = $this->reserva('Processing', $this->idGatewayManual);
        $otra = $this->reserva('Processing', $this->idGatewayManual);
        $recorder->record($uno, ['gateway_alias' => 'pagomovil']);
        $recorder->record($otra, ['gateway_alias' => 'pagomovil']);

        $this->assertSame(1, $recorder->markStatus($uno, ManualPayment::STATUS_REJECTED));
        $this->assertTrue($recorder->hasPending($otra));
        $this->assertFalse($recorder->hasPending($uno));
    }

    /** Si la migración aún no se ejecutó, los pagos existentes no se interrumpen. */
    public function test_los_pagos_continuan_si_falta_la_tabla_de_trazabilidad(): void
    {
        Schema::drop('manual_payments');
        PaymentRecorder::flushTableCache();
        $reserva = $this->reserva('Processing', $this->idGatewayManual);

        $this->assertNull((new PaymentRecorder)->record($reserva, ['gateway_alias' => 'pagomovil']));
        $this->assertSame(0, (new PaymentRecorder)->markStatus($reserva, ManualPayment::STATUS_APPROVED));
        $this->assertFalse((new PaymentRecorder)->hasPending($reserva));
    }

    /** El envío de un segundo comprobante se rechaza antes de validar o guardar archivos. */
    public function test_la_pasarela_rechaza_un_segundo_comprobante(): void
    {
        $reserva = $this->reserva('Processing', $this->idGatewayManual);
        (new PaymentRecorder)->record($reserva, ['gateway_alias' => 'directbanktransfer']);
        session(['payment_method' => 'directbanktransfer', 'payment_booking_id' => $reserva->id]);

        $respuesta = (new PasarelaPagoController())->makePayment(Request::create('/gateway/pay/directbanktransfer/complete', 'POST'));

        $this->assertSame(url('trips/active'), $respuesta->getTargetUrl());
        $this->assertSame('alert-danger', session('alert-class'));
    }

    // ---------------------------------------------------------------- bank_dates

    /** Las noches se registran una sola vez por reserva, incluso si se repite el proceso. */
    public function test_bank_dates_se_registra_sin_duplicados(): void
    {
        DB::table('bank_dates')->insert(['booking_id' => 6, 'date' => '2026-12-01']);
        $metodo = new \ReflectionMethod(PaymentController::class, 'registerBankDates');
        $metodo->setAccessible(true);
        $fechas = [
            ['booking_id' => 5, 'date' => '2026-12-10'],
            ['booking_id' => 5, 'date' => '2026-12-10'],
            ['booking_id' => 5, 'date' => '2026-12-11'],
            ['booking_id' => 5, 'date' => '2026-12-12'],
        ];

        $metodo->invoke(new PaymentController, 5, $fechas);
        $metodo->invoke(new PaymentController, 5, $fechas);

        $this->assertSame(3, DB::table('bank_dates')->where('booking_id', 5)->count());
        $this->assertSame(1, DB::table('bank_dates')->where('booking_id', 6)->count(), 'Otras reservas no se tocan.');
    }

    /** La migración de limpieza elimina solo filas exactamente duplicadas y es idempotente. */
    public function test_la_migracion_limpia_duplicados_historicos(): void
    {
        DB::table('bank_dates')->insert([
            ['booking_id' => 1, 'date' => '2026-12-05'],
            ['booking_id' => 1, 'date' => '2026-12-05'],
            ['booking_id' => 1, 'date' => '2026-12-06'],
            ['booking_id' => 2, 'date' => '2026-12-05'],
            ['booking_id' => 2, 'date' => '2026-12-05'],
        ]);
        $migracion = require base_path('Modules/Gateway/Database/Migrations/2026_12_08_100100_deduplicate_bank_dates.php');

        $migracion->up();
        $migracion->up();

        $this->assertSame(3, DB::table('bank_dates')->count());
        $this->assertSame(1, DB::table('bank_dates')->where(['booking_id' => 1, 'date' => '2026-12-05'])->count());
        $this->assertSame(1, DB::table('bank_dates')->where(['booking_id' => 1, 'date' => '2026-12-06'])->count());
        $this->assertSame(1, DB::table('bank_dates')->where(['booking_id' => 2, 'date' => '2026-12-05'])->count());
    }

    // ---------------------------------------------------------------- configuración administrativa

    private function guardarConfiguracion(array $datos, array $archivos = []): void
    {
        config(['pagomovil.images.folder' => 'uploads/pagomovil_prueba']);
        $solicitud = Request::create('/admin/pagomovil/store', 'POST', $datos, [], $archivos);
        (new PagoMovilController)->store($solicitud);
    }

    private function datosFormulario(array $extra = []): array
    {
        return array_merge([
            'name' => 'Pago Móvil Venezuela', 'phone' => '0414-1234567', 'document' => 'V-12345678',
            'bank_code' => '0134', 'holder' => '', 'currency_id' => $this->idVes, 'status' => '1',
        ], $extra);
    }

    /** Guarda la configuración completa y rechaza datos inválidos sin modificar la existente. */
    public function test_valida_y_guarda_la_configuracion(): void
    {
        $this->guardarConfiguracion($this->datosFormulario());
        $fila = DB::table('gateways')->where('alias', 'pagomovil')->first();
        $this->assertSame('Pago Móvil Venezuela', $fila->name);
        $this->assertSame(1, (int) $fila->status);
        $datos = json_decode($fila->data, true);
        $this->assertSame('V-12345678', $datos['document']);
        $this->assertSame('0134', $datos['bank_code']);
        $this->assertSame($this->idVes, $datos['currency_id']);

        $invalidos = [
            ['name' => ''], ['phone' => ''], ['phone' => 'abc'], ['document' => ''], ['bank_code' => '9999'],
            ['bank_code' => ''], ['currency_id' => 999], ['currency_id' => DB::table('currency')->where('code', 'CNY')->value('id')],
            ['status' => '7'],
        ];
        foreach ($invalidos as $cambio) {
            $this->guardarConfiguracion($this->datosFormulario($cambio));
            $this->assertSame('fail', session('AddonStatus'), json_encode($cambio));
            $this->assertSame('Pago Móvil Venezuela', DB::table('gateways')->where('alias', 'pagomovil')->value('name'));
        }
    }

    /** El QR y el logo se pueden cargar, sustituir y eliminar; solo se aceptan imágenes reales. */
    public function test_gestiona_las_imagenes_del_qr_y_el_logo(): void
    {
        $this->guardarConfiguracion($this->datosFormulario(), ['qr_image' => $this->png('qr.png'), 'logo_image' => $this->png('logo.png')]);
        $datos = json_decode(DB::table('gateways')->where('alias', 'pagomovil')->value('data'), true);
        $carpeta = public_path('uploads/pagomovil_prueba');
        $this->assertFileExists($carpeta . '/' . $datos['qr_image']);
        $this->assertFileExists($carpeta . '/' . $datos['logo_image']);
        $this->assertStringNotContainsString('qr.png', $datos['qr_image'], 'El nombre del cliente no se conserva.');

        // Sin archivo nuevo ni casilla de eliminar, se conservan.
        $this->guardarConfiguracion($this->datosFormulario());
        $this->assertSame($datos['qr_image'], json_decode(DB::table('gateways')->where('alias', 'pagomovil')->value('data'), true)['qr_image']);

        // Sustituir el QR elimina el anterior.
        $this->guardarConfiguracion($this->datosFormulario(), ['qr_image' => $this->png('nuevo.png')]);
        $nuevo = json_decode(DB::table('gateways')->where('alias', 'pagomovil')->value('data'), true);
        $this->assertNotSame($datos['qr_image'], $nuevo['qr_image']);
        $this->assertFileDoesNotExist($carpeta . '/' . $datos['qr_image']);
        $this->assertFileExists($carpeta . '/' . $nuevo['qr_image']);

        // Eliminar el logo borra el archivo y deja la configuración sin imagen.
        $this->guardarConfiguracion($this->datosFormulario(['remove_logo' => '1']));
        $final = json_decode(DB::table('gateways')->where('alias', 'pagomovil')->value('data'), true);
        $this->assertNull($final['logo_image']);
        $this->assertFileDoesNotExist($carpeta . '/' . $datos['logo_image']);

        // Un archivo que no es imagen se rechaza.
        $this->guardarConfiguracion($this->datosFormulario(), ['qr_image' => $this->archivo('<?php echo 1;', 'qr.png')]);
        $this->assertSame('fail', session('AddonStatus'));
        $this->assertSame($nuevo['qr_image'], json_decode(DB::table('gateways')->where('alias', 'pagomovil')->value('data'), true)['qr_image']);
    }

    // ---------------------------------------------------------------- Binance - USDT

    private function configurarBinance(array $extra = [], int $estado = 1): void
    {
        $datos = array_merge([
            'name' => 'Binance - USDT', 'email' => 'pagos@ejemplo.com', 'binance_id' => '123456789',
            'pay_link' => 'https://s.binance.com/abc123', 'status' => (string) $estado, 'qr_image' => null,
        ], $extra);
        DB::table('gateways')->where('alias', 'binanceusdt')->delete();
        DB::table('gateways')->insert([
            'alias' => 'binanceusdt', 'name' => $datos['name'], 'data' => json_encode($datos), 'status' => $estado,
        ]);
    }

    /** Binance cobra siempre en USD con la tasa de Ajustes, sin depender de una divisa guardada. */
    public function test_binance_cobra_en_usd_y_queda_pendiente(): void
    {
        Storage::fake('comprobantes_privados');
        $this->configurarBinance();

        $this->listaDePrecios(88.0, 'EUR');
        $respuesta = (new BinanceUsdtProcessor)->pay(Request::create('/', 'POST', ['note' => 'Pagado', 'amount' => '1'], [], ['attachment' => [$this->pdf()]]));
        $datos = $respuesta->payload();

        $this->assertSame('pending', $respuesta->getStatus());
        $this->assertSame('binanceusdt', $respuesta->payment_method->alias);
        $this->assertSame('USD', $datos['currency_code']);
        $this->assertEquals(100.0, $datos['expected_amount']);
        $destinatario = array_column($datos['recipient_snapshot'], 'value', 'label');
        $this->assertSame('pagos@ejemplo.com', $destinatario['Binance email']);
        $this->assertSame('123456789', $destinatario['Binance ID']);
        $this->assertSame('https://s.binance.com/abc123', $destinatario['Payment link']);
    }

    /** Un medio inactivo, o USD inactivo en Ajustes, se rechaza antes de guardar comprobantes. */
    public function test_binance_rechaza_medio_inactivo_o_usd_no_disponible(): void
    {
        Storage::fake('comprobantes_privados');
        $this->listaDePrecios(10.0, 'USD');
        $solicitud = fn () => Request::create('/', 'POST', ['note' => 'x'], [], ['attachment' => [$this->png()]]);

        $this->configurarBinance([], 0);
        try {
            (new BinanceUsdtProcessor)->pay($solicitud());
            $this->fail('Un medio inactivo no debe procesar pagos.');
        } catch (RuntimeException $error) {
            $this->assertSame([], Storage::disk('comprobantes_privados')->allFiles());
        }

        $this->configurarBinance();
        DB::table('currency')->where('code', 'USD')->update(['status' => 'Inactive']);
        Cache::flush();
        $this->expectException(RuntimeException::class);
        (new BinanceUsdtProcessor)->pay($solicitud());
    }

    private function guardarBinance(array $datos, array $archivos = []): void
    {
        config(['binanceusdt.images.folder' => 'uploads/pagomovil_prueba']);
        (new BinanceUsdtController)->store(Request::create('/admin/binanceusdt/store', 'POST', $datos, [], $archivos));
    }

    private function datosBinance(array $extra = []): array
    {
        return array_merge([
            'name' => 'Binance - USDT', 'email' => 'pagos@ejemplo.com', 'binance_id' => '123456789',
            'pay_link' => 'https://s.binance.com/abc123', 'status' => '1',
        ], $extra);
    }

    /** Valida y guarda la configuración; el enlace solo admite https y el QR es opcional. */
    public function test_binance_valida_y_guarda_la_configuracion(): void
    {
        $this->guardarBinance($this->datosBinance());
        $fila = DB::table('gateways')->where('alias', 'binanceusdt')->first();
        $this->assertSame('Binance - USDT', $fila->name);
        $datos = json_decode($fila->data, true);
        $this->assertSame('123456789', $datos['binance_id']);
        $this->assertNull($datos['qr_image']);

        $invalidos = [
            ['name' => ''], ['email' => ''], ['email' => 'no-es-correo'], ['binance_id' => ''], ['binance_id' => 'a b'],
            ['pay_link' => ''], ['pay_link' => 'http://s.binance.com/x'], ['pay_link' => 'javascript:alert(1)'],
            ['pay_link' => 'binance://pay'], ['status' => '7'],
        ];
        foreach ($invalidos as $cambio) {
            $this->guardarBinance($this->datosBinance(['name' => 'Otro nombre'] + $cambio));
            $this->assertSame('fail', session('AddonStatus'), json_encode($cambio));
            $this->assertSame('Binance - USDT', DB::table('gateways')->where('alias', 'binanceusdt')->value('name'));
        }
    }

    /** El QR se carga, sustituye y elimina; un archivo que no es imagen se rechaza. */
    public function test_binance_gestiona_el_qr(): void
    {
        $this->guardarBinance($this->datosBinance(), ['qr_image' => $this->png('qr.png')]);
        $carpeta = public_path('uploads/pagomovil_prueba');
        $qr = json_decode(DB::table('gateways')->where('alias', 'binanceusdt')->value('data'), true)['qr_image'];
        $this->assertFileExists($carpeta . '/' . $qr);
        $this->assertStringNotContainsString('qr.png', $qr);

        $this->guardarBinance($this->datosBinance());
        $this->assertSame($qr, json_decode(DB::table('gateways')->where('alias', 'binanceusdt')->value('data'), true)['qr_image']);

        $this->guardarBinance($this->datosBinance(), ['qr_image' => $this->archivo('<?php echo 1;', 'qr.png')]);
        $this->assertSame('fail', session('AddonStatus'));
        $this->assertFileExists($carpeta . '/' . $qr);

        $this->guardarBinance($this->datosBinance(['remove_qr' => '1']));
        $this->assertNull(json_decode(DB::table('gateways')->where('alias', 'binanceusdt')->value('data'), true)['qr_image']);
        $this->assertFileDoesNotExist($carpeta . '/' . $qr);
    }
}
