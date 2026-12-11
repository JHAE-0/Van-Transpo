<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservations';

    /** @var array<int, string> */
    public const OCCUPIED_STATUSES = ['active', 'boarded'];

    protected $fillable = [
        'trip_id',
        'user_id',
        'travel_date',
        'seat_number',
        'code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'trip_id' => 'integer',
            'user_id' => 'integer',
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

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user?->name ?? '—',
        );
    }

    protected function contactNumber(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user?->phone ?? '—',
        );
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
