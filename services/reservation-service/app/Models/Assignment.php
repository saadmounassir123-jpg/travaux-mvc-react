<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'worker_id',
        'date_mission',
        'statut',
        'remplace',
    ];

    protected function casts(): array
    {
        return [
            'reservation_id' => 'integer',
            'worker_id' => 'integer',
            'date_mission' => 'date:Y-m-d',
            'remplace' => 'integer',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
