<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessoes_estacionamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('veiculo_id')->constrained('veiculos');
            $table->foreignId('area_id')->constrained('areas_estacionamento');
            $table->string('status', 20)->default('ativa');
            $table->string('placa_snapshot', 10);
            $table->string('referencia_externa', 80)->nullable()->unique();
            $table->timestamp('iniciada_em');
            $table->timestamp('expira_em');
            $table->timestamp('encerrada_em')->nullable();
            $table->boolean('renovacao_automatica')->default(true);
            $table->unsignedInteger('renovacoes')->default(0);
            $table->unsignedInteger('valor_total_centavos')->default(0);
            $table->timestamp('aviso_expiracao_enviado_em')->nullable();
            $table->timestamp('ultima_renovacao_em')->nullable();
            $table->timestamps();

            $table->index(['status', 'expira_em']);
            $table->index(['user_id', 'status']);
            $table->index(['veiculo_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessoes_estacionamento');
    }
};
