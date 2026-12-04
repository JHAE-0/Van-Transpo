<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_email',
        'actor_role',
        'terminal_id',
        'terminal_name',
        'action',
        'description',
        'method',
        'path',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'terminal_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
