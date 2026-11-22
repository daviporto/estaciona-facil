<?php

namespace App\Models;

use App\Enums\TipoEvento;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sessao_id',
    'tipo',
    'minutos',
    'valor_centavos',
    'referencia_externa',
    'mensagem',
    'dados',
])]
class EventoSessao extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'eventos_sessao';

    protected function casts(): array
    {
        return [
            'tipo' => TipoEvento::class,
            'minutos' => 'integer',
            'valor_centavos' => 'integer',
            'dados' => 'array',
        ];
    }

    public function sessao(): BelongsTo
    {
        return $this->belongsTo(SessaoEstacionamento::class, 'sessao_id');
    }
}
