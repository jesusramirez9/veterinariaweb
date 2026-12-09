<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Colegiatura del Colegio Médico Veterinario del Perú (firma de certificados)
        Schema::table('users', fn (Blueprint $t) => $t->string('cmvp', 10)->nullable()->after('sucursal_id'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('cmvp'));
    }
};
