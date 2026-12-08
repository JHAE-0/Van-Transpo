<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DayOfWeek extends Model
{
    /**
     * @var array<int, string>
     */
    public const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    protected $table = 'days_of_week';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'day_name',
    ];

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'trip_operating_days', 'day_id', 'trip_id');
    }

    /**
     * Ensure all ISO weekday lookup rows (1..7) exist in days_of_week.
     */
    public static function ensureSeeded(): void
    {
        if (static::count() >= count(self::DAYS)) {
            return;
        }

        foreach (self::DAYS as $id => $dayName) {
            static::updateOrCreate(['id' => $id], ['day_name' => $dayName]);
        }
    }
}
