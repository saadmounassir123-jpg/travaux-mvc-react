<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ad extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre',
        'image',
        'emplacement',
        'date_debut',
        'date_fin',
        'affichages',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
            'affichages' => 'integer',
            'actif' => 'boolean',
        ];
    }

    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'titre' => $this->titre,
            'image' => $this->image,
            'emplacement' => $this->emplacement,
            'date_debut' => $this->date_debut->toDateString(),
            'date_fin' => $this->date_fin->toDateString(),
            'affichages' => (int) $this->affichages,
            'actif' => (bool) $this->actif,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
