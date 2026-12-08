<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const STUDENT = 'student';

    public const OPERATOR = 'operator';

    public const SUPER_ADMIN = 'super_admin';

    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = [
        'name',
    ];

    /**
     * @var array<string, int>
     */
    private static array $idCache = [];

    /**
     * @var array<int, string>
     */
    private static array $nameCache = [];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    /**
     * Resolve the primary key ID for a role name, seeding the lookup row if absent.
     */
    public static function idFor(string $name): int
    {
        if (isset(self::$idCache[$name])) {
            return self::$idCache[$name];
        }

        $role = static::firstOrCreate(['name' => $name]);
        self::$idCache[$name] = (int) $role->id;
        self::$nameCache[(int) $role->id] = $role->name;

        return self::$idCache[$name];
    }

    /**
     * Resolve the role name for a role ID.
     */
    public static function nameFor(?int $roleId): ?string
    {
        if ($roleId === null) {
            return null;
        }

        if (isset(self::$nameCache[$roleId])) {
            return self::$nameCache[$roleId];
        }

        $name = static::whereKey($roleId)->value('name');
        if ($name !== null) {
            self::$nameCache[$roleId] = $name;
            self::$idCache[$name] = $roleId;
        }

        return $name;
    }
}
