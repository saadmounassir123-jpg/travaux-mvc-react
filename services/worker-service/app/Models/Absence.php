<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_id',
        'date_absence',
        'motif',
        'justifiee',
        'statut',
        'retenue',
        'assignment_id',
        'remplacant_id',
    ];

    protected function casts(): array
    {
        return [
            'worker_id' => 'integer',
            'date_absence' => 'date:Y-m-d',
            'justifiee' => 'boolean',
            'retenue' => 'float',
            'assignment_id' => 'integer',
            'remplacant_id' => 'integer',
        ];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function remplacant(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'remplacant_id');
    }
}
