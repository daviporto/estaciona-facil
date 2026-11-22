<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas_estacionamento', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nome', 120);
            $table->string('bairro', 80);
            $table->string('logradouro', 160);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('vagas_totais')->default(1);
            $table->unsignedInteger('minutos_por_periodo')->default(60);
            $table->unsignedInteger('duracao_maxima_minutos')->default(120);
            $table->unsignedInteger('preco_periodo_centavos')->default(500);
            $table->string('abre_as', 5)->default('08:00');
            $table->string('fecha_as', 5)->default('18:00');
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index('ativo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas_estacionamento');
    }
};
