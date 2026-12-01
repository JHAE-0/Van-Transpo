<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservations';

    protected $fillable = [
        'trip_id',
        'user_id',
        'travel_date',
        'name',
        'contact_number',
        'code',
        'status',
        'seat_number',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'seat_number' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Determine whether an active reservation's trip departure time has already passed.
     */
    public function isExpired(): bool
    {
        if ($this->status !== 'active' || ! $this->trip) {
            return false;
        }

        $timezone = 'Asia/Manila';
        $now = now()->setTimezone($timezone);
        $departureAt = Carbon::parse(
            $this->travel_date->toDateString().' '.$this->trip->departure_time,
            $timezone
        );

        return $now->greaterThan($departureAt);
    }
}
