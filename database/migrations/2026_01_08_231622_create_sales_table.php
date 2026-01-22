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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            // Por ahora lo dejamos nullable (después lo conectamos con login)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Ubicación donde se hizo la venta (TIENDA)
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();

            $table->decimal('total', 10, 2)->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
