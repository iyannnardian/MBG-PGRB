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
        Schema::create('kas_kecils', function (Blueprint $table) {
            $table->id('id_kas');
            $table->date('tanggal');
            $table->string('keterangan', 255);
            $table->decimal('jumlah', 15, 2); // Nominal pengeluaran dalam Rupiah
            $table->decimal('qty', 10, 2)->nullable();
            $table->unsignedBigInteger('id_satuan')->nullable();
            $table->timestamps();

            $table->foreign('id_satuan')->references('id_satuan')->on('satuans')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kas_kecils');
    }
};
