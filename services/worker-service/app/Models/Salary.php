<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_id',
        'mois',
        'annee',
        'salaire_base',
        'jours_absence',
        'retenues',
        'salaire_net',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'worker_id' => 'integer',
            'mois' => 'integer',
            'annee' => 'integer',
            'salaire_base' => 'float',
            'jours_absence' => 'integer',
            'retenues' => 'float',
            'salaire_net' => 'float',
        ];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
