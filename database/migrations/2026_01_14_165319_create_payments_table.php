<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained()
                ->cascadeOnDelete();
            // customer_id referencia a customers.id

            $table->foreignId('sale_id')
                ->constrained()
                ->cascadeOnDelete();
            // sale_id referencia a sales.id (al inicio: obligatorio)

            $table->decimal('amount', 12, 2);

            $table->string('method')->default('cash');
            // efectivo/transfer/etc (string simple por ahora)

            $table->string('reference')->nullable();
            // nro operación, etc

            $table->dateTime('paid_at')->nullable();
            // cuándo se pagó (si lo envías). Si no, usas now()

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
