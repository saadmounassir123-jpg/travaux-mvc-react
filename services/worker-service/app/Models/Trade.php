<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trade extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'tarif_journalier',
    ];

    protected function casts(): array
    {
        return [
            'tarif_journalier' => 'float',
        ];
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }
}
