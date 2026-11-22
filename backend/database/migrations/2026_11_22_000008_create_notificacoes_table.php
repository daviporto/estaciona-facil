<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sessao_id')->nullable()->constrained('sessoes_estacionamento')->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('titulo', 120);
            $table->text('mensagem');
            $table->json('dados')->nullable();
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'lida_em']);
            $table->index(['sessao_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
