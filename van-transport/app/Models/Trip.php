<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use HasFactory;

    protected $table = 'trips';

    protected $fillable = [
        'stop_id',
        'destination_id',
        'departure_time',
        'fare',
        'capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stop_id' => 'integer',
            'destination_id' => 'integer',
            'departure_time' => 'string',
            'fare' => 'decimal:2',
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(Stop::class, 'stop_id');
    }

    public function destinationRecord(): BelongsTo
    {
        return $this->belongsTo(Destination::class, 'destination_id');
    }

    public function operatingDays(): BelongsToMany
    {
        return $this->belongsToMany(DayOfWeek::class, 'trip_operating_days', 'trip_id', 'day_id')
            ->orderBy('days_of_week.id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'trip_id');
    }

    public function scopeForTerminal(Builder $query, int $terminalId): Builder
    {
        return $query->where('stop_id', $terminalId);
    }

    /**
     * Resolve or set the trip destination name via destinations lookup table.
     */
    protected function destination(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->destinationRecord?->name,
            set: function (string $value): array {
                $this->unsetRelation('destinationRecord');

                return ['destination_id' => Destination::resolveId($value)];
            },
        );
    }

    /**
     * Expose operating day IDs (1..7) from the trip_operating_days join table.
     */
    protected function daysOfWeek(): Attribute
    {
        return Attribute::make(
            get: function (): array {
                if (! $this->exists) {
                    return [1, 2, 3, 4, 5, 6, 7];
                }

                $days = $this->relationLoaded('operatingDays')
                    ? $this->operatingDays
                    : $this->operatingDays()->get();

                return $days->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();
            },
        );
    }

    /**
     * Sync ISO weekday IDs (1..7) in trip_operating_days.
     *
     * @param  array<int, int|string>  $dayIds
     */
    public function syncOperatingDays(array $dayIds): void
    {
        DayOfWeek::ensureSeeded();

        $normalized = array_values(array_unique(array_filter(
            array_map('intval', $dayIds),
            fn (int $day) => $day >= 1 && $day <= 7
        )));
        sort($normalized);

        $this->operatingDays()->sync($normalized);
        $this->unsetRelation('operatingDays');
    }

    public function seatsLeftForDate(string|Carbon $date): int
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        $activeReservationsCount = $this->reservations()
            ->where('travel_date', $dateStr)
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
            ->count();

        return max(0, $this->capacity - $activeReservationsCount);
    }

    /**
     * Build the van's seat rows for this trip's capacity.
     *
     * @return array<int, array{type: string, seats: array<int, int>}>
     */
    public function seatLayout(): array
    {
        return self::layoutForCapacity((int) $this->capacity);
    }

    /**
     * Build the van's seat rows for an arbitrary capacity.
     *
     * @return array<int, array{type: string, seats: array<int, int>}>
     */
    public static function layoutForCapacity(int $capacity): array
    {
        $capacity = max(0, $capacity);

        if ($capacity === 0) {
            return [];
        }

        // A 12-seater mirrors the 13-seat shell but drops the middle seat of
        // the rear row, leaving a visible gap between the two back seats.
        if ($capacity === 12) {
            return [
                ['type' => 'front', 'seats' => [1]],
                ['type' => 'middle', 'seats' => [2, 3, 4]],
                ['type' => 'middle', 'seats' => [5, 6, 7]],
                ['type' => 'middle', 'seats' => [8, 9, 10]],
                ['type' => 'back', 'seats' => [11, 12], 'center_gap' => true],
            ];
        }

        $frontOptions = (array) config('transport.seat_layout.front_options', [2, 1]);
        $middleSize = max(1, (int) config('transport.seat_layout.middle_row_size', 3));
        $backOptions = (array) config('transport.seat_layout.back_options', [4, 3]);

        $front = 0;
        $middleRows = 0;
        $back = 0;
        $found = false;

        foreach ($frontOptions as $candidateFront) {
            foreach ($backOptions as $candidateBack) {
                $remaining = $capacity - $candidateFront - $candidateBack;

                if ($remaining >= 0 && $remaining % $middleSize === 0) {
                    $front = (int) $candidateFront;
                    $back = (int) $candidateBack;
                    $middleRows = intdiv($remaining, $middleSize);
                    $found = true;
                    break 2;
                }
            }
        }

        if (! $found) {
            $front = min(2, $capacity);
            $remaining = $capacity - $front;
            $middleRows = intdiv($remaining, $middleSize);
            $back = $remaining % $middleSize;
        }

        $layout = [];
        $seat = 1;

        if ($front > 0) {
            $layout[] = ['type' => 'front', 'seats' => range($seat, $seat + $front - 1)];
            $seat += $front;
        }

        for ($row = 0; $row < $middleRows; $row++) {
            $layout[] = ['type' => 'middle', 'seats' => range($seat, $seat + $middleSize - 1)];
            $seat += $middleSize;
        }

        if ($back > 0) {
            $layout[] = ['type' => 'back', 'seats' => range($seat, $seat + $back - 1)];
        }

        return $layout;
    }

    public function runsOnWeekday(int $isoWeekday): bool
    {
        return in_array($isoWeekday, $this->days_of_week, true);
    }

    public function isPastCutoff(string|Carbon $date): bool
    {
        $carbonDate = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $now = now()->setTimezone('Asia/Manila');

        if ($carbonDate->isBefore($now->toDateString())) {
            return true;
        }

        if ($carbonDate->isAfter($now->toDateString())) {
            return false;
        }

        $departureToday = Carbon::parse($now->toDateString().' '.$this->departure_time, 'Asia/Manila');
        $cutoffTime = $departureToday->subMinutes(config('transport.cutoff_minutes', 15));

        return $now->greaterThanOrEqualTo($cutoffTime);
    }

    public function isAvailableForDate(string|Carbon $date): bool
    {
        $carbonDate = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);

        if (! $this->is_active) {
            return false;
        }

        if (! $this->runsOnWeekday((int) $carbonDate->format('N'))) {
            return false;
        }

        if ($this->isPastCutoff($carbonDate)) {
            return false;
        }

        return $this->seatsLeftForDate($carbonDate) > 0;
    }

    protected function formattedDepartureTime(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->departure_time)->format('h:i A')
        );
    }
}
