<?php

/** Comprueba el aislamiento, orden y conversión a texto de las respuestas de mediación. */

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        Schema::create('plantillas_textos', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->string('contexto')->nullable();
            $tabla->string('nombre')->nullable();
            $tabla->text('contenido')->nullable();
            $tabla->integer('orden')->nullable();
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
        $resultado = (new PlantillasTextoService())->opcionesMediacion();
        $this->assertSame([1, 2, 3], array_column($resultado, 'id'));
        $this->assertSame("Hola\nGracias", $resultado[1]['texto']);
    }

    /** La lista vacía permite seguir usando el chat sin plantillas. */
    public function test_devuelve_lista_vacia_sin_respuestas(): void
    {
        $this->assertSame([], (new PlantillasTextoService())->opcionesMediacion());
    }
}
