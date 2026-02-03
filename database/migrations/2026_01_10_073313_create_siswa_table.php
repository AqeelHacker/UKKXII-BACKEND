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
    Schema::create('siswa', function (Blueprint $table) {
        $table->id();
        $table->string('nama_siswa', 100);
        $table->text('alamat')->nullable();
        $table->string('telp', 20)->nullable();
        $table->string('foto')->nullable();
        $table->foreignId('id_user')
              ->constrained('users')
              ->onDelete('cascade');
        $table->timestamps();
    });
}

};
