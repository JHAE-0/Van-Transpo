<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'terminal_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'terminal_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Build a normalized full name from first name, optional middle initial, and last name.
     */
    public static function formatFullName(string $firstName, ?string $middleInitial, string $lastName): string
    {
        $first = trim((string) preg_replace('/\s+/', ' ', $firstName));
        $last = trim((string) preg_replace('/\s+/', ' ', $lastName));
        $middle = rtrim(strtoupper(trim((string) $middleInitial)), '.');

        $parts = [$first];
        if ($middle !== '') {
            $parts[] = $middle.'.';
        }
        $parts[] = $last;

        return implode(' ', array_filter($parts, fn (string $part) => $part !== ''));
    }

    /**
     * Extract the user's first name from their full name.
     */
    public function firstName(): string
    {
        $trimmed = trim((string) $this->name);

        if ($trimmed === '') {
            return 'Account';
        }

        $parts = preg_split('/\s+/', $trimmed);

        return $parts[0] ?? $trimmed;
    }

    public function terminal(): BelongsTo
    {
        return $this->belongsTo(Stop::class, 'terminal_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'user_id');
    }

    /**
     * Find the student's active reservation for the given travel date, if any.
     */
    public function activeReservationForDate(Carbon|string $date): ?Reservation
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return $this->reservations()
            ->with('trip.stop')
            ->where('travel_date', $dateStr)
            ->where('status', 'active')
            ->get()
            ->first(fn (Reservation $reservation) => ! $reservation->isExpired());
    }

    /**
     * Normalize Philippine mobile numbers (+639XXXXXXXXX or 639XXXXXXXXX) to 09XXXXXXXXX.
     */
    public static function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));

        if (str_starts_with($cleaned, '+639')) {
            return '09'.substr($cleaned, 4);
        }

        if (str_starts_with($cleaned, '639')) {
            return '09'.substr($cleaned, 3);
        }

        return $cleaned;
    }
}
