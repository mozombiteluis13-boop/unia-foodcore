<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos_kiosco', function (Blueprint $table) {
            $table->json('presentaciones')->nullable()->after('precio');
        });
    }

    public function down(): void
    {
        Schema::table('productos_kiosco', function (Blueprint $table) {
            $table->dropColumn('presentaciones');
        });
    }
};