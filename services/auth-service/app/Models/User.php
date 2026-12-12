<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'email',
        'mot_de_passe',
        'telephone',
        'adresse',
        'role',
        'statut',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'mot_de_passe',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function getAuthPassword(): string
    {
        return $this->mot_de_passe;
    }

    /**
     * Format JSON compatible avec le frontend LocaOuvriers.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'telephone' => $this->telephone ?? '',
            'adresse' => $this->adresse ?? '',
            'role' => $this->role,
            'statut' => $this->statut,
        ];
    }
}
