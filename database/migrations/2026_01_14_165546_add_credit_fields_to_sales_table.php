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
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->after('location_id')
                ->constrained()
                ->nullOnDelete();
            // si se borra el cliente, no borras la venta (se queda customer_id null)

            $table->string('sale_type')
                ->default('cash')
                ->after('customer_id');
            // cash | credit (o mixed si luego lo necesitas)

            $table->decimal('paid_amount', 12, 2)
                ->default(0)
                ->after('total');

            $table->decimal('balance', 12, 2)
                ->default(0)
                ->after('paid_amount');

            $table->string('status')
                ->default('paid')
                ->after('balance');
            // paid | pending | void (si anulas en el futuro)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['sale_type', 'paid_amount', 'balance', 'status']);
        });
    }
};
