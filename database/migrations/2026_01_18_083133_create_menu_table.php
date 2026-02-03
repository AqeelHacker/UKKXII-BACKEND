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
    Schema::create('menu', function (Blueprint $table) {
        $table->id();
        $table->string('nama_menu', 100);
        $table->decimal('harga', 10, 2);
        $table->enum('jenis', ['makanan', 'minuman']);
        $table->text('deskripsi')->nullable();
        $table->string('foto')->nullable();

        $table->foreignId('id_stan')
              ->constrained('stan')
              ->onDelete('cascade');

        $table->timestamps();
    });
}

};
