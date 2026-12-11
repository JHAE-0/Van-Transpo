<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'role_id',
        'first_name',
        'middle_initial',
        'last_name',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role_id' => 'integer',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function roleRecord(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function operatorTerminal(): HasOne
    {
        return $this->hasOne(OperatorTerminal::class, 'user_id');
    }

    public function operatorRequest(): HasOne
    {
        return $this->hasOne(OperatorRequest::class, 'user_id');
    }

    public function terminal(): HasOneThrough
    {
        return $this->hasOneThrough(
            Stop::class,
            OperatorTerminal::class,
            'user_id',
            'id',
            'id',
            'stop_id'
        );
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'user_id');
    }

    public function scopeForRole(Builder $query, string $roleName): Builder
    {
        return $query->where('role_id', Role::idFor($roleName));
    }

    public function isStudent(): bool
    {
        return $this->role === Role::STUDENT;
    }

    public function isOperator(): bool
    {
        return $this->role === Role::OPERATOR;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SUPER_ADMIN;
    }

    /**
     * Resolve or assign the user's role name via role_id.
     */
    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('roleRecord')
                ? $this->roleRecord?->name
                : Role::nameFor($this->role_id),
            set: fn (string $value) => ['role_id' => Role::idFor($value)],
        );
    }

    /**
     * Compute or split the user's full name across first_name, middle_initial, and last_name.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => static::formatFullName(
                (string) $this->first_name,
                $this->middle_initial,
                (string) $this->last_name
            ),
            set: fn (string $value) => static::splitFullName($value),
        );
    }

    /**
     * Resolve the operator's assigned terminal ID from operator_terminals.
     */
    protected function terminalId(): Attribute
    {
        return Attribute::make(
            get: function (): ?int {
                if ($this->relationLoaded('operatorTerminal')) {
                    return $this->operatorTerminal?->stop_id;
                }

                if ($this->relationLoaded('terminal')) {
                    return $this->terminal?->id;
                }

                if (! $this->exists) {
                    return null;
                }

                $stopId = $this->operatorTerminal()->value('stop_id');

                return $stopId !== null ? (int) $stopId : null;
            },
        );
    }

    /**
     * Assign or clear this operator's terminal mapping in operator_terminals.
     */
    public function assignTerminal(?int $stopId): void
    {
        if ($stopId === null) {
            OperatorTerminal::where('user_id', $this->id)->delete();
        } else {
            OperatorTerminal::updateOrCreate(
                ['user_id' => $this->id],
                ['stop_id' => $stopId, 'assigned_at' => now()]
            );
        }

        $this->unsetRelation('operatorTerminal');
        $this->unsetRelation('terminal');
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
     * Split a full name string into first_name, middle_initial, and last_name columns.
     *
     * @return array{first_name: string, middle_initial: ?string, last_name: string}
     */
    public static function splitFullName(string $fullName): array
    {
        $trimmed = trim((string) preg_replace('/\s+/', ' ', $fullName));

        if ($trimmed === '') {
            return [
                'first_name' => '',
                'middle_initial' => null,
                'last_name' => '',
            ];
        }

        if (preg_match('/^(.+?)\s+([A-Za-z]{1,4})\.\s+(\S+)$/', $trimmed, $matches) === 1) {
            return [
                'first_name' => trim($matches[1]),
                'middle_initial' => strtoupper($matches[2]),
                'last_name' => trim($matches[3]),
            ];
        }

        $lastSpace = strrpos($trimmed, ' ');
        if ($lastSpace !== false) {
            return [
                'first_name' => trim(substr($trimmed, 0, $lastSpace)),
                'middle_initial' => null,
                'last_name' => trim(substr($trimmed, $lastSpace + 1)),
            ];
        }

        return [
            'first_name' => $trimmed,
            'middle_initial' => null,
            'last_name' => $trimmed,
        ];
    }

    /**
     * Extract the user's first name.
     */
    public function firstName(): string
    {
        $first = trim((string) $this->first_name);

        return $first !== '' ? $first : 'Account';
    }

    /**
     * Find the student's active reservation for the given travel date, if any.
     */
    public function activeReservationForDate(Carbon|string $date): ?Reservation
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return $this->reservations()
            ->with(['trip.stop', 'trip.destinationRecord'])
            ->where('travel_date', $dateStr)
            ->whereIn('status', Reservation::OCCUPIED_STATUSES)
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
