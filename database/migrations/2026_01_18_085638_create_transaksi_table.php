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
        Schema::create('transaksi_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_transaksi')
                  ->constrained('transaksi')
                  ->cascadeOnDelete();

            $table->foreignId('id_menu')
                  ->constrained('menu')
                  ->cascadeOnDelete();

            $table->integer('qty');

            // HARGA ASLI MENU
            $table->decimal('harga', 12, 2);

            // SNAPSHOT DISKON
            $table->integer('diskon_persen')->default(0);
            $table->decimal('potongan', 12, 2)->default(0);

            // HARGA SETELAH DISKON PER ITEM
            $table->decimal('harga_final', 12, 2)->default(0);

            // TOTAL * QTY
            $table->decimal('subtotal', 12, 2);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // TADI SALAH DROP TABLE
        Schema::dropIfExists('transaksi_detail');
    }
};
