<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'sessao_id',
    'tipo',
    'titulo',
    'mensagem',
    'dados',
    'lida_em',
])]
class Notificacao extends Model
{
    use HasFactory;

    protected $table = 'notificacoes';

    protected function casts(): array
    {
        return [
            'dados' => 'array',
            'lida_em' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessao(): BelongsTo
    {
        return $this->belongsTo(SessaoEstacionamento::class, 'sessao_id');
    }
}
