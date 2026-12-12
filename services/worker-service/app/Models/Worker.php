<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'trade_id',
        'nom',
        'email',
        'telephone',
        'specialites',
        'salaire_mensuel',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'trade_id' => 'integer',
            'salaire_mensuel' => 'float',
        ];
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(Salary::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'user_id' => (int) $this->user_id,
            'trade_id' => (int) $this->trade_id,
            'specialites' => $this->specialites ?? '',
            'salaire_mensuel' => number_format((float) $this->salaire_mensuel, 2, '.', ''),
            'statut' => $this->statut,
            'nom' => $this->nom,
            'email' => $this->email,
            'telephone' => $this->telephone ?? '',
            'metier' => $this->trade?->nom ?? '',
        ];
    }
}
