<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('document', 12)->nullable()->unique()->after('email');
            $table->string('phone', 20)->nullable()->after('document');
            $table->string('address')->nullable()->after('phone');
            $table->boolean('marketing_opt_in')->default(false)->after('address');
            $table->foreignId('sucursal_id')->nullable()->after('marketing_opt_in');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['document', 'phone', 'address', 'marketing_opt_in', 'sucursal_id']));
    }
};
