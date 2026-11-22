<?php

namespace App\Models;

use App\Enums\StatusSessao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'veiculo_id',
    'area_id',
    'status',
    'placa_snapshot',
    'referencia_externa',
    'iniciada_em',
    'expira_em',
    'encerrada_em',
    'renovacao_automatica',
    'renovacoes',
    'valor_total_centavos',
    'aviso_expiracao_enviado_em',
    'ultima_renovacao_em',
])]
class SessaoEstacionamento extends Model
{
    use HasFactory;

    protected $table = 'sessoes_estacionamento';

    protected function casts(): array
    {
        return [
            'status' => StatusSessao::class,
            'iniciada_em' => 'datetime',
            'expira_em' => 'datetime',
            'encerrada_em' => 'datetime',
            'renovacao_automatica' => 'boolean',
            'renovacoes' => 'integer',
            'valor_total_centavos' => 'integer',
            'aviso_expiracao_enviado_em' => 'datetime',
            'ultima_renovacao_em' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaEstacionamento::class, 'area_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoSessao::class, 'sessao_id');
    }
}
