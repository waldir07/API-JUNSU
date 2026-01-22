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
        Schema::create('customers', function (Blueprint $table) {
            $table->id(); // PK autoincremental

            $table->string('name'); // Nombre del cliente
            $table->string('document')->nullable(); // DNI/RUC/etc opcional
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->boolean('credit_enabled')->default(false); 
            // si el cliente puede comprar a crédito

            $table->decimal('credit_limit', 12, 2)->default(0);
            // límite de crédito (12 dígitos, 2 decimales)

            $table->text('notes')->nullable();

            $table->timestamps(); // created_at / updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
