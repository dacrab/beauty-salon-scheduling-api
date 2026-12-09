<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'specialist_id',
        'service_id',
        'start_at',
        'end_at',
        'canceled',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'canceled' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('canceled', false);
    }

    public function scopeForSpecialist(Builder $query, int $specialistId): Builder
    {
        return $query->where('specialist_id', $specialistId);
    }
}
