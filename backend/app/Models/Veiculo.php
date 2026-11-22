<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'placa', 'marca', 'modelo', 'cor', 'ativo'])]
class Veiculo extends Model
{
    use HasFactory;

    protected $table = 'veiculos';

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessoes(): HasMany
    {
        return $this->hasMany(SessaoEstacionamento::class);
    }
}
