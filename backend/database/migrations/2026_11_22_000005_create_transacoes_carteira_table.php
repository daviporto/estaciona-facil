<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacoes_carteira', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carteira_id')->constrained('carteiras')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->integer('valor_centavos');
            $table->bigInteger('saldo_apos_centavos');
            $table->string('descricao', 160);
            $table->string('referencia_tipo', 40)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('chave_idempotencia', 100)->nullable();
            $table->timestamps();

            $table->unique(['carteira_id', 'chave_idempotencia']);
            $table->index(['carteira_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacoes_carteira');
    }
};
