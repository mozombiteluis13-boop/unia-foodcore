<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('consumos')) {
            return;
        }

        Schema::table('consumos', function (Blueprint $table) {
            if (!Schema::hasColumn('consumos', 'modalidad_entrega')) {
                $table->string('modalidad_entrega', 20)->default('comedor');
            }

            if (!Schema::hasColumn('consumos', 'ubicacion_unia')) {
                $table->string('ubicacion_unia', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('consumos')) {
            return;
        }

        Schema::table('consumos', function (Blueprint $table) {
            if (Schema::hasColumn('consumos', 'ubicacion_unia')) {
                $table->dropColumn('ubicacion_unia');
            }

            if (Schema::hasColumn('consumos', 'modalidad_entrega')) {
                $table->dropColumn('modalidad_entrega');
            }
        });
    }
};