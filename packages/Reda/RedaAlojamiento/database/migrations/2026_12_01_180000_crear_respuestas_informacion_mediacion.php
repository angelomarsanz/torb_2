<?php

/** Guarda respuestas individuales y vincula sus archivos sin modificar la tabla de disputas. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Crea el historial de respuestas y la referencia opcional en los archivos existentes. */
    public function up(): void
    {
        Schema::create('respuestas_informacion_mediacion', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->unsignedBigInteger('solicitud_id')->nullable()->index();
            $tabla->unsignedInteger('usuario_id')->nullable()->index();
            $tabla->text('respuesta')->nullable();
            $tabla->timestamps();
        });
        Schema::table('archivos_informacion_mediacion', function (Blueprint $tabla) {
            $tabla->unsignedBigInteger('respuesta_id')->nullable()->index();
        });
    }

    /** Evita borrar respuestas guardadas y conserva los archivos históricos. */
    public function down(): void
    {
        if (DB::table('respuestas_informacion_mediacion')->exists()
            || DB::table('archivos_informacion_mediacion')->whereNotNull('respuesta_id')->exists()) {
            throw new \RuntimeException('No se puede revertir la migración: existen respuestas de información adicional.');
        }
        Schema::table('archivos_informacion_mediacion', function (Blueprint $tabla) {
            $tabla->dropIndex(['respuesta_id']);
            $tabla->dropColumn('respuesta_id');
        });
        Schema::dropIfExists('respuestas_informacion_mediacion');
    }
};
