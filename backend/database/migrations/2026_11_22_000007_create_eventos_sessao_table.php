<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_sessao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sessao_id')->constrained('sessoes_estacionamento')->cascadeOnDelete();
            $table->string('tipo', 40);
            $table->unsignedInteger('minutos')->nullable();
            $table->integer('valor_centavos')->nullable();
            $table->string('referencia_externa', 80)->nullable();
            $table->string('mensagem', 255)->nullable();
            $table->json('dados')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['sessao_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_sessao');
    }
};
