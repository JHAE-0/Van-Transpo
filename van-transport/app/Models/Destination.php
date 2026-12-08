<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    protected $table = 'destinations';

    public $timestamps = false;

    protected $fillable = [
        'name',
    ];

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'destination_id');
    }

    /**
     * Find or create a destination record by trimmed name and return its ID.
     */
    public static function resolveId(string $name): int
    {
        $normalized = trim((string) preg_replace('/\s+/', ' ', $name));

        return (int) static::firstOrCreate(['name' => $normalized])->id;
    }
}
