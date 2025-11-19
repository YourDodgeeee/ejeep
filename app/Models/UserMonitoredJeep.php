<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserMonitoredJeep extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'jeep_id',
        'notifications_enabled',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notifications_enabled' => 'boolean',
        ];
    }

    /**
     * Get the user that is monitoring the jeep
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the jeep being monitored
     */
    public function jeep()
    {
        return $this->belongsTo(Jeep::class);
    }
}

