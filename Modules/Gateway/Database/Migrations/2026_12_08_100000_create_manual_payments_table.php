<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Crea la tabla auxiliar manual_payments: trazabilidad de los pagos de confirmación manual
 * (Pago Móvil, Binance USDT, Transferencia Bancaria, etc.). No modifica tablas originales.
 * Todas las columnas, salvo el id, aceptan valores nulos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('manual_payments')) {
            return;
        }

        Schema::create('manual_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payable_type')->nullable();
            $table->unsignedBigInteger('payable_id')->nullable();
            $table->string('gateway_alias', 100)->nullable();
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->string('gateway_name')->nullable();
            $table->decimal('base_amount', 16, 2)->nullable();
            $table->string('base_currency_code', 10)->nullable();
            $table->unsignedInteger('currency_id')->nullable();
            $table->string('currency_code', 10)->nullable();
            $table->decimal('rate_used', 16, 6)->nullable();
            $table->decimal('expected_amount', 16, 2)->nullable();
            $table->json('recipient_snapshot')->nullable();
            $table->json('receipts')->nullable();
            $table->string('status', 20)->nullable()->default('pending');
            $table->timestamps();

            $table->index(['payable_type', 'payable_id'], 'manual_payments_payable_index');
            $table->index('status', 'manual_payments_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_payments');
    }
};
