<?php

namespace App\Models;

use App\Enums\TipoTransacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'carteira_id',
    'tipo',
    'valor_centavos',
    'saldo_apos_centavos',
    'descricao',
    'referencia_tipo',
    'referencia_id',
    'chave_idempotencia',
])]
class TransacaoCarteira extends Model
{
    use HasFactory;

    protected $table = 'transacoes_carteira';

    protected function casts(): array
    {
        return [
            'tipo' => TipoTransacao::class,
            'valor_centavos' => 'integer',
            'saldo_apos_centavos' => 'integer',
        ];
    }

    public function carteira(): BelongsTo
    {
        return $this->belongsTo(Carteira::class);
    }
}
