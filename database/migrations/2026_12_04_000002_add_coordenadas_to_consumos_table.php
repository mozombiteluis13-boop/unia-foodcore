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
            if (!Schema::hasColumn('consumos', 'latitud')) {
                $table->decimal('latitud', 10, 7)->nullable();
            }

            if (!Schema::hasColumn('consumos', 'longitud')) {
                $table->decimal('longitud', 10, 7)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('consumos')) {
            return;
        }

        Schema::table('consumos', function (Blueprint $table) {
            if (Schema::hasColumn('consumos', 'longitud')) {
                $table->dropColumn('longitud');
            }

            if (Schema::hasColumn('consumos', 'latitud')) {
                $table->dropColumn('latitud');
            }
        });
    }
};