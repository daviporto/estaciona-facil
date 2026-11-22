<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'codigo',
    'nome',
    'bairro',
    'logradouro',
    'latitude',
    'longitude',
    'vagas_totais',
    'minutos_por_periodo',
    'duracao_maxima_minutos',
    'preco_periodo_centavos',
    'abre_as',
    'fecha_as',
    'ativo',
])]
class AreaEstacionamento extends Model
{
    use HasFactory;

    protected $table = 'areas_estacionamento';

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'vagas_totais' => 'integer',
            'minutos_por_periodo' => 'integer',
            'duracao_maxima_minutos' => 'integer',
            'preco_periodo_centavos' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    public function sessoes(): HasMany
    {
        return $this->hasMany(SessaoEstacionamento::class, 'area_id');
    }
}
