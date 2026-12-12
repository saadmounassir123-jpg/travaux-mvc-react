<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'trade_id',
        'nombre_ouvriers',
        'date_debut',
        'date_fin',
        'adresse',
        'description',
        'montant',
        'statut',
        'paye',
    ];

    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'trade_id' => 'integer',
            'nombre_ouvriers' => 'integer',
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
            'montant' => 'float',
            'paye' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function syncStatusFromAssignments(): void
    {
        $total = $this->assignments()->count();
        if ($total === 0) {
            return;
        }

        $done = $this->assignments()->where('statut', 'terminee')->count();
        $started = $this->assignments()->whereIn('statut', ['en_cours', 'terminee'])->count();

        if ($done === $total) {
            $this->update(['statut' => 'terminee']);
        } elseif ($started > 0) {
            $this->update(['statut' => 'en_cours']);
        }
    }
}
