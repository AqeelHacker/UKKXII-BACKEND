<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diskon', function (Blueprint $table) {
            // Tipe diskon: global atau per_jenis
            $table->enum('tipe_diskon', ['global', 'per_jenis'])
                  ->default('global')
                  ->after('persen');
            
            // Jenis menu yang didiskon (nullable untuk global)
            $table->enum('jenis_menu', ['makanan', 'minuman'])
                  ->nullable()
                  ->after('tipe_diskon');
        });
    }

    public function down(): void
    {
        Schema::table('diskon', function (Blueprint $table) {
            $table->dropColumn(['tipe_diskon', 'jenis_menu']);
        });
    }
};