<?php

/** Crea una bitácora auxiliar, fechada e inmutable, para las acciones y transiciones de mediación. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Crea la bitácora sin alterar las tablas originales. */
    public function up(): void
    {
        Schema::create('eventos_mediacion', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->unsignedBigInteger('disputa_id')->nullable()->index();
            $tabla->string('actor_tipo')->nullable()->index();
            $tabla->unsignedInteger('actor_id')->nullable()->index();
            $tabla->string('accion')->nullable()->index();
            $tabla->longText('datos')->nullable();
            $tabla->timestamps();
        });
    }

    /** No elimina los registros de auditoría existentes. */
    public function down(): void
    {
        if (DB::table('eventos_mediacion')->exists()) {
            throw new \RuntimeException('No se puede revertir la migración: existen eventos de auditoría de mediación.');
        }
        Schema::dropIfExists('eventos_mediacion');
    }
};
