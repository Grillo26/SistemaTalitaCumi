<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock actual de cada material por sucursal (10.2/RF-005, RN-003).
     */
    public function up(): void
    {
        Schema::create('material_stock_sucursal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('material_didactico')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->unique(['material_id', 'sucursal_id'], 'material_stock_sucursal_uk');
            $table->index(['sucursal_id', 'stock']);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE material_stock_sucursal ADD CONSTRAINT material_stock_sucursal_stock_no_negativo CHECK (stock >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('material_stock_sucursal');
    }
};
